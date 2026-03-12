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
     * Subscription is taken from the payment's linked invoice (payments have invoice_id, not subscription_id).
     */
    public function createFromPayment(int $paymentId): Invoice
    {
        $payment = Payment::with(['customer.user', 'invoice.subscription.package'])->findOrFail($paymentId);

        // Check if an invoice already exists that was generated for this payment (payment_id set)
        $existingInvoice = Invoice::where('payment_id', $paymentId)->first();
        if ($existingInvoice) {
            throw new \Exception('An invoice already exists for this payment.');
        }

        $description = 'Payment';
        $subscriptionId = null;

        if ($payment->invoice && $payment->invoice->subscription) {
            $subscriptionId = $payment->invoice->subscription_id;
            $sub = $payment->invoice->subscription;
            $packageName = $sub->package->name ?? 'Subscription';
            $description = $packageName . ' - Payment';
        }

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
            'subscription_id' => $subscriptionId,
            'payment_id' => $payment->id,
            'created_by' => auth()->id(),
            'items' => $items,
            'tax_rate' => 0,
            'discount_amount' => $payment->discount ?? 0,
            'status' => 'paid',
            'delivery_status' => 'draft',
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
     * This is the primary method for generating recurring invoices.
     * The invoice itself tracks the billing period.
     */
    public function createFromSubscription(
        int $subscriptionId, 
        \Carbon\Carbon $periodStart, 
        \Carbon\Carbon $periodEnd, 
        int $dueDays = 30
    ): Invoice {
        $subscription = Subscription::with(['customer', 'package'])->findOrFail($subscriptionId);

        // Get current active snapshot for this package
        $snapshot = \App\Models\PackageSnapshot::where('package_id', $subscription->package_id)
            ->whereNull('effective_to')
            ->first();

        if (!$snapshot) {
            // If no snapshot exists, create one
            $packageService = new \App\Services\PackageService();
            $snapshot = $packageService->getOrCreateActiveSnapshot($subscription->package);
        }

        // Check if invoice already exists for this period
        $existingInvoice = Invoice::where('subscription_id', $subscriptionId)
            ->where('period_start_date', $periodStart->toDateString())
            ->where('period_end_date', $periodEnd->toDateString())
            ->first();
            
        if ($existingInvoice) {
            throw new \Exception('An invoice already exists for this subscription period.');
        }

        // Use snapshot data (historical package details)
        $packageName = $snapshot->name ?? $subscription->package->name ?? 'Subscription';
        $packagePrice = $snapshot->sale_price; // Use snapshot price

        $items = [
            [
                'description' => $packageName . ' - Monthly Subscription',
                'quantity' => 1,
                'unit_price' => $packagePrice,
                'total' => $packagePrice,
            ],
        ];

        // Calculate totals
        $subtotal = $packagePrice;
        $discountAmount = 0;
        $lateFee = 0;
        $total = $subtotal - $discountAmount + $lateFee;

        $settings = $this->getCompanySettings();

        $invoice = Invoice::create([
            'customer_id' => $subscription->customer_id,
            'subscription_id' => $subscription->id,
            'period_start_date' => $periodStart,
            'period_end_date' => $periodEnd,
            'package_snapshot_id' => $snapshot->id,
            'billing_amount' => $packagePrice,
            'created_by' => auth()->id(),
            'items' => $items,
            'subtotal' => $subtotal,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'discount_amount' => $discountAmount,
            'total' => $total,
            'status' => 'unpaid',
            'delivery_status' => 'draft',
            'issue_date' => now(),
            'due_date' => $periodStart->copy()->addDays($dueDays),
            'currency' => $settings['currency'] ?? 'PKR',
        ]);

        return $invoice;
    }


    /**
     * Generate invoices for subscriptions that need billing.
     * This should be run daily to create invoices a few days before period ends.
     * 
     * @param int $daysBeforeExpiration Number of days before period expiration to generate invoice
     * @param int $dueDays Number of days after period end for invoice due date
     */
    public function generateInvoicesForUpcomingPeriods(int $daysBeforeExpiration = 7, int $dueDays = 0): array
    {
        $targetDate = now()->addDays($daysBeforeExpiration);
        
        // Find active subscriptions that need invoices
        $subscriptions = Subscription::where('status', 'active')
            ->with(['invoices' => function ($query) {
                $query->whereNotNull('period_end_date')
                      ->orderBy('period_end_date', 'desc');
            }])
            ->get();

        $generated = [];
        $errors = [];

        foreach ($subscriptions as $subscription) {
            try {
                // Determine period dates based on last invoice or subscription dates
                $lastInvoice = $subscription->invoices->first();
                
                if ($lastInvoice && $lastInvoice->period_end_date) {
                    // Next period starts when last invoice period ends
                    $periodStart = $lastInvoice->period_end_date;
                } else {
                    // No previous invoice - use subscription start_date or end_date
                    $periodStart = $subscription->end_date 
                        ?? $subscription->start_date 
                        ?? now();
                }
                
                // Check if period is approaching (within targetDate)
                if ($periodStart->greaterThan($targetDate)) {
                    continue; // Too early, skip
                }
                
                $periodEnd = $periodStart->copy()->addMonth();

                // Check if invoice already exists for this period
                $existingInvoice = Invoice::where('subscription_id', $subscription->id)
                    ->where('period_start_date', $periodStart->toDateString())
                    ->where('period_end_date', $periodEnd->toDateString())
                    ->first();

                if ($existingInvoice) {
                    continue; // Skip if invoice already exists
                }

                $invoice = $this->createFromSubscription(
                    $subscription->id,
                    $periodStart,
                    $periodEnd,
                    $dueDays
                );

                $generated[] = [
                    'invoice_id' => $invoice->id,
                    'subscription_id' => $subscription->id,
                    'period_start' => $periodStart->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                ];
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
            'invoices' => $generated,
            'errors' => $errors,
        ];
    }

    /**
     * Bulk generate invoices for active subscriptions (backward compatibility).
     * @deprecated Use generateInvoicesForUpcomingPeriods instead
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
                $periodStart = $subscription->end_date
                    ?? $subscription->start_date
                    ?? now();
                $periodEnd = $periodStart->copy()->addMonth();

                $invoice = $this->createFromSubscription(
                    $subscription->id,
                    $periodStart,
                    $periodEnd,
                    $dueDays
                );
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
        
        Invoice::whereIn('status', ['unpaid', 'partial'])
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
            'unpaid_amount' => $invoices->whereIn('status', ['unpaid', 'overdue', 'partial'])->sum('total'),
            'overdue_amount' => $invoices->where('status', 'overdue')->sum('total'),
            'by_status' => $invoices->groupBy('status')->map->count(),
        ];
    }
}
