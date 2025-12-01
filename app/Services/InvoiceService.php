<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\GeneralSetting;
use App\Models\CommunicationSetting;
use App\Models\Communication;
use App\Models\CommunicationRecipient;
use App\Models\Customer;
use App\Mail\InvoiceMail;
use App\Services\WhatsAppService;
use App\Services\EmailService;
use App\Jobs\SendWhatsAppMessage;
use App\Jobs\SendEmailMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceService
{
    /**
     * Generate PDF for an invoice.
     */
    public function generatePdf(Invoice $invoice): \Barryvdh\DomPDF\PDF
    {
        $invoice->load(['customer.user', 'subscription']);
        
        $settings = $this->getCompanySettings();
        
        $data = [
            'invoice' => $invoice,
            'company' => $settings,
            'items' => $invoice->items ?? [],
        ];

        $pdf = Pdf::loadView('invoices.pdf', $data);
        $pdf->setPaper('a4', 'portrait');
        
        return $pdf;
    }

    /**
     * Send invoice to customer via email, WhatsApp, or both.
     */
    public function sendInvoice(Invoice $invoice, string $method = 'email'): bool
    {
        // Ensure customer and user relationships are loaded
        if (!$invoice->relationLoaded('customer')) {
            $invoice->load('customer');
        }
        if ($invoice->customer && !$invoice->customer->relationLoaded('user')) {
            $invoice->customer->load('user');
        }
        
        $settings = $this->getCompanySettings();
        $sent = false;

        // Send via Email
        if ($method === 'email' || $method === 'both') {
            $customerEmail = $invoice->customer?->user?->email ?? null;
            
            if (!$customerEmail) {
                if ($method === 'email') {
                    throw new \Exception('Customer does not have an email address.');
                }
            } else {
                // Check if email is configured
                $emailSettings = CommunicationSetting::getChannelSettings('email');
                if (!($emailSettings['enabled'] ?? false) || empty($emailSettings['from_address'] ?? '')) {
                    if ($method === 'email') {
                        throw new \Exception('Email is not configured. Please configure email settings in Communication Settings.');
                    }
                } else {
                    // Create Communication record for tracking
                    $communication = $this->createInvoiceCommunication($invoice, 'Email', $settings);
                    
                    // Get or create recipient
                    $recipient = CommunicationRecipient::firstOrCreate([
                        'communication_id' => $communication->id,
                        'recipient_id' => $invoice->customer_id,
                        'recipient_type' => Customer::class,
                    ], [
                        'status' => 'pending',
                    ]);
                    
                    // Send email with PDF attachment using Mail facade
                    $pdf = $this->generatePdf($invoice);
                    
                    try {
                        Mail::send('emails.invoice', [
                            'invoice' => $invoice,
                            'company' => $settings,
                        ], function ($message) use ($invoice, $customerEmail, $pdf, $settings) {
                            $message->to($customerEmail)
                                ->subject("Invoice {$invoice->invoice_number} from {$settings['company_name']}")
                                ->attachData($pdf->output(), "{$invoice->invoice_number}.pdf", [
                                    'mime' => 'application/pdf',
                                ]);
                        });
                        
                        // Update recipient status
                        $recipient->update([
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);
                        
                        // Update communication status
                        $communication->update([
                            'status' => 'Sent',
                            'sent_at' => now(),
                            'delivered_count' => 1,
                        ]);
                        
                        $sent = true;
                    } catch (\Exception $e) {
                        // Update recipient status to failed
                        $recipient->update([
                            'status' => 'failed',
                            'error_message' => $e->getMessage(),
                        ]);
                        
                        // Update communication status
                        $communication->update([
                            'status' => 'Failed',
                            'failed_count' => 1,
                        ]);
                        
                        throw $e;
                    }
                }
            }
        }

        // Send via WhatsApp
        if ($method === 'whatsapp' || $method === 'both') {
            $customerPhone = $invoice->customer?->user?->phone ?? null;
            
            if (!$customerPhone) {
                if ($method === 'whatsapp') {
                    throw new \Exception('Customer does not have a phone number.');
                }
            } else {
                // Check if WhatsApp is configured
                $whatsAppService = app(WhatsAppService::class);
                if (!$whatsAppService->isConfigured()) {
                    if ($method === 'whatsapp') {
                        throw new \Exception('WhatsApp is not configured. Please configure WhatsApp settings in Communication Settings.');
                    }
                } else {
                    // Create Communication and CommunicationRecipient for tracking
                    $communication = $this->createInvoiceCommunication($invoice, 'WhatsApp', $settings);
                    
                    // Get or create recipient
                    $recipient = CommunicationRecipient::firstOrCreate([
                        'communication_id' => $communication->id,
                        'recipient_id' => $invoice->customer_id,
                        'recipient_type' => Customer::class,
                    ], [
                        'status' => 'pending',
                    ]);
                    
                    // Dispatch WhatsApp job
                    SendWhatsAppMessage::dispatch($recipient);
                    $sent = true;
                }
            }
        }

        if (!$sent) {
            throw new \Exception('No valid sending method available. Please configure email or WhatsApp settings.');
        }

        $invoice->markAsSent();

        return true;
    }

    /**
     * Create a Communication record for invoice sending.
     */
    protected function createInvoiceCommunication(Invoice $invoice, string $type, array $settings): Communication
    {
        $customerName = $invoice->customer?->user?->name ?? 'Unknown Customer';
        $issueDate = is_string($invoice->issue_date) ? $invoice->issue_date : $invoice->issue_date->format('Y-m-d');
        $dueDate = is_string($invoice->due_date) ? $invoice->due_date : $invoice->due_date->format('Y-m-d');
        
        $subject = "Invoice {$invoice->invoice_number} from {$settings['company_name']}";
        
        if ($type === 'WhatsApp') {
            $message = $this->generateInvoiceWhatsAppMessage($invoice, $settings);
        } else {
            // Email message
            $message = "Dear {$customerName},\n\n";
            $message .= "Please find attached invoice {$invoice->invoice_number}.\n\n";
            $message .= "Issue Date: {$issueDate}\n";
            $message .= "Due Date: {$dueDate}\n";
            $message .= "Total Amount: " . number_format($invoice->total, 2) . " {$invoice->currency}\n\n";
            if ($invoice->notes) {
                $message .= "Notes: {$invoice->notes}\n\n";
            }
            $message .= "Thank you for your business!";
        }
        
        return Communication::create([
            'type' => $type,
            'recipient_type' => Customer::class,
            'subject' => $subject,
            'message' => $message,
            'template_id' => null,
            'template_variables' => [
                'invoice_number' => $invoice->invoice_number,
                'customer_name' => $customerName,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'total' => number_format($invoice->total, 2),
                'currency' => $invoice->currency,
            ],
            'send_immediately' => true,
            'scheduled_at' => null,
            'status' => 'Sending',
            'total_recipients' => 1,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Generate WhatsApp message for invoice.
     */
    protected function generateInvoiceWhatsAppMessage(Invoice $invoice, array $settings): string
    {
        $issueDate = is_string($invoice->issue_date) ? $invoice->issue_date : $invoice->issue_date->format('Y-m-d');
        $dueDate = is_string($invoice->due_date) ? $invoice->due_date : $invoice->due_date->format('Y-m-d');
        
        $customerName = $invoice->customer?->user?->name ?? 'Unknown Customer';
        $message = "📄 *Invoice {$invoice->invoice_number}*\n\n";
        $message .= "From: {$settings['company_name']}\n";
        $message .= "Customer: {$customerName}\n";
        $message .= "Issue Date: {$issueDate}\n";
        $message .= "Due Date: {$dueDate}\n\n";
        
        if (!empty($invoice->items)) {
            $message .= "*Items:*\n";
            foreach ($invoice->items as $item) {
                $message .= "• {$item['description']} - {$item['quantity']} x " . number_format($item['unit_price'], 2) . "\n";
            }
        }
        
        $message .= "\n";
        $message .= "Subtotal: " . number_format($invoice->subtotal, 2) . " {$invoice->currency}\n";
        if ($invoice->tax_amount > 0) {
            $message .= "Tax: " . number_format($invoice->tax_amount, 2) . " {$invoice->currency}\n";
        }
        if ($invoice->discount_amount > 0) {
            $message .= "Discount: -" . number_format($invoice->discount_amount, 2) . " {$invoice->currency}\n";
        }
        $message .= "*Total: " . number_format($invoice->total, 2) . " {$invoice->currency}*\n";
        
        if ($invoice->amount_due > 0) {
            $message .= "\n*Amount Due: " . number_format($invoice->amount_due, 2) . " {$invoice->currency}*\n";
        }
        
        if ($invoice->notes) {
            $message .= "\n*Notes:*\n{$invoice->notes}\n";
        }
        
        return $message;
    }

    /**
     * Create invoice/receipt from a payment.
     */
    public function createFromPayment(int $paymentId): Invoice
    {
        $payment = Payment::with(['customer.user', 'subscription.package'])->findOrFail($paymentId);
        
        // Check if invoice already exists for this payment
        $existingInvoice = Invoice::where('payment_id', $paymentId)->first();
        if ($existingInvoice) {
            throw new \Exception('An invoice already exists for this payment.');
        }

        $description = 'Payment';
        
        // If payment is linked to a subscription, include package details
        if ($payment->subscription) {
            $packageSnapshot = $payment->subscription->package_snapshot ?? [];
            $packageName = $packageSnapshot['name'] ?? $payment->subscription->package->name ?? 'Subscription';
            $description = $packageName . ' - Payment';
        }

        // Add payment method info if available
        if ($payment->payment_method) {
            $description .= ' (' . ucfirst($payment->payment_method) . ')';
        }

        $items = [
            [
                'description' => $description,
                'quantity' => 1,
                'unit_price' => $payment->amount,
                'total' => $payment->amount,
            ],
        ];

        // If there's a late fee, add it as a separate line item
        if ($payment->late_fee && $payment->late_fee > 0) {
            $items[] = [
                'description' => 'Late Fee',
                'quantity' => 1,
                'unit_price' => $payment->late_fee,
                'total' => $payment->late_fee,
            ];
        }

        $settings = $this->getCompanySettings();

        $invoice = Invoice::create([
            'customer_id' => $payment->customer_id,
            'subscription_id' => $payment->subscription_id,
            'payment_id' => $payment->id,
            'created_by' => auth()->id(),
            'items' => $items,
            'tax_rate' => 0,
            'discount_amount' => $payment->discount ?? 0,
            'status' => 'paid', // Payment already made, so invoice is paid
            'issue_date' => $payment->pay_date ?? $payment->created_at,
            'due_date' => $payment->pay_date ?? $payment->created_at,
            'paid_at' => $payment->pay_date ?? $payment->created_at,
            'currency' => $settings['currency'] ?? 'PKR',
            'notes' => $payment->notes ?? null,
        ]);

        return $invoice;
    }

    /**
     * Create invoice from a subscription (for billing before payment).
     */
    public function createFromSubscription(int $subscriptionId, int $dueDays = 30): Invoice
    {
        $subscription = Subscription::with(['customer', 'package'])->findOrFail($subscriptionId);
        
        $packageSnapshot = $subscription->package_snapshot ?? [];
        $packageName = $packageSnapshot['name'] ?? $subscription->package->name ?? 'Subscription';
        $packagePrice = $packageSnapshot['sale_price'] ?? $subscription->package->sale_price ?? 0;

        $items = [
            [
                'description' => $packageName . ' - Monthly Subscription',
                'quantity' => 1,
                'unit_price' => $packagePrice,
                'total' => $packagePrice,
            ],
        ];

        // Add any addons if available
        if (!empty($packageSnapshot['addons'])) {
            foreach ($packageSnapshot['addons'] as $addon) {
                $items[] = [
                    'description' => $addon['name'] ?? 'Add-on',
                    'quantity' => 1,
                    'unit_price' => $addon['price'] ?? 0,
                    'total' => $addon['price'] ?? 0,
                ];
            }
        }

        $invoice = Invoice::create([
            'customer_id' => $subscription->customer_id,
            'subscription_id' => $subscription->id,
            'created_by' => auth()->id(),
            'items' => $items,
            'tax_rate' => 0,
            'discount_amount' => 0,
            'status' => 'draft',
            'issue_date' => now(),
            'due_date' => now()->addDays($dueDays),
            'currency' => $this->getCompanySettings()['currency'] ?? 'PKR',
        ]);

        return $invoice;
    }

    /**
     * Bulk generate invoices for active subscriptions.
     */
    public function bulkGenerateForActiveSubscriptions(int $dueDays = 30): array
    {
        $subscriptions = Subscription::where('status', 'active')
            ->whereDoesntHave('invoices', function ($query) {
                $query->whereMonth('issue_date', now()->month)
                    ->whereYear('issue_date', now()->year);
            })
            ->get();

        $generated = [];
        $errors = [];

        foreach ($subscriptions as $subscription) {
            try {
                $invoice = $this->createFromSubscription($subscription->id, $dueDays);
                $generated[] = $invoice->id;
            } catch (\Exception $e) {
                $errors[] = [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'generated' => count($generated),
            'failed' => count($errors),
            'invoice_ids' => $generated,
            'errors' => $errors,
        ];
    }

    /**
     * Mark overdue invoices.
     */
    public function markOverdueInvoices(): int
    {
        $count = 0;
        
        Invoice::whereIn('status', ['sent', 'partial'])
            ->where('due_date', '<', now())
            ->each(function ($invoice) use (&$count) {
                $invoice->update(['status' => 'overdue']);
                $count++;
            });

        return $count;
    }

    /**
     * Get company settings for invoice.
     */
    protected function getCompanySettings(): array
    {
        $settings = GeneralSetting::first();
        
        return [
            'company_name' => $settings->company_name ?? tenant('company_name') ?? 'Company',
            'company_email' => $settings->company_email ?? tenant('email') ?? '',
            'company_phone' => $settings->company_phone ?? tenant('phone') ?? '',
            'company_address' => $settings->company_address ?? tenant('address') ?? '',
            'company_logo' => $settings->company_logo ?? null,
            'currency' => $settings->currency ?? 'PKR',
            'tax_number' => $settings->tax_number ?? '',
            'invoice_prefix' => $settings->invoice_prefix ?? 'INV',
            'invoice_notes' => $settings->invoice_notes ?? '',
            'invoice_terms' => $settings->invoice_terms ?? 'Payment is due within the specified due date. Late payments may incur additional charges.',
        ];
    }

    /**
     * Calculate invoice statistics for a period.
     */
    public function getStatistics(?string $startDate = null, ?string $endDate = null): array
    {
        $query = Invoice::query();

        if ($startDate) {
            $query->whereDate('issue_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('issue_date', '<=', $endDate);
        }

        $invoices = $query->get();

        return [
            'total_invoices' => $invoices->count(),
            'total_amount' => $invoices->sum('total'),
            'paid_amount' => $invoices->where('status', 'paid')->sum('total'),
            'unpaid_amount' => $invoices->whereIn('status', ['sent', 'overdue', 'partial'])->sum('total'),
            'overdue_amount' => $invoices->where('status', 'overdue')->sum('total'),
            'by_status' => $invoices->groupBy('status')->map->count(),
        ];
    }
}

