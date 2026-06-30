<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Customer;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService,
        protected PaymentService $paymentService
    ) {}

    /**
     * Display a listing of invoices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::with(['customer.user', 'subscription', 'creator']);

        // Filter by status (use "unpaid" to include unpaid, overdue, partial)
        if ($request->has('status') && $request->status !== 'all') {
            if ($request->status === 'unpaid') {
                $query->unpaid();
            } else {
                $query->where('status', $request->status);
            }
        }

        // Filter by customer
        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('issue_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('issue_date', '<=', $request->to_date);
        }

        // Filter overdue
        if ($request->boolean('overdue')) {
            $query->overdue();
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('customer.user', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Sorting
        $sortField = $request->get('sort_field', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $invoices = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => InvoiceResource::collection($invoices),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
        ]);
    }

    /**
     * Store a newly created invoice.
     */
    public function store(InvoiceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['status'] = $data['status'] ?? 'unpaid';
        $data['delivery_status'] = $data['delivery_status'] ?? 'draft';

        $invoice = Invoice::create($data);
        $invoice->load(['customer.user', 'subscription', 'creator']);

        return response()->json([
            'status' => true,
            'message' => 'Invoice created successfully.',
            'data' => new InvoiceResource($invoice),
        ], 201);
    }

    /**
     * Display the specified invoice.
     */
    public function show($id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->load(['customer.user', 'subscription', 'payment', 'creator']);

        return response()->json([
            'status' => true,
            'data' => new InvoiceResource($invoice),
        ]);
    }

    /**
     * Update the specified invoice.
     */
    public function update(InvoiceRequest $request, $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        
        if (!$invoice->canBeEdited()) {
            return response()->json([
                'status' => false,
                'message' => 'This invoice cannot be edited. Only draft invoices can be modified.',
            ], 422);
        }

        $invoice->update($request->validated());
        $invoice->load(['customer.user', 'subscription', 'creator']);

        return response()->json([
            'status' => true,
            'message' => 'Invoice updated successfully.',
            'data' => new InvoiceResource($invoice),
        ]);
    }

    /**
     * Remove the specified invoice.
     */
    public function destroy($id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        
        if ($invoice->isPaid()) {
            return response()->json([
                'status' => false,
                'message' => 'Paid invoices cannot be deleted.',
            ], 422);
        }

        $invoice->delete();

        return response()->json([
            'status' => true,
            'message' => 'Invoice deleted successfully.',
        ]);
    }

    /**
     * Send invoice to customer via email, WhatsApp, or both.
     */
    public function send(Request $request, $id): JsonResponse
    {
        $invoice = Invoice::with(['customer.user', 'subscription'])->findOrFail($id);
        
        if (!$invoice->canBeSent()) {
            return response()->json([
                'status' => false,
                'message' => 'This invoice cannot be sent.',
            ], 422);
        }

        $method = $request->input('method', 'email'); // email, whatsapp, or both

        try {
            $result = $this->invoiceService->sendInvoice($invoice, $method);
            
            $message = 'Invoice sent successfully';
            if ($method === 'both') {
                $message = 'Invoice sent via email and WhatsApp';
            } elseif ($method === 'whatsapp') {
                $message = 'Invoice sent via WhatsApp';
            }
            
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => new InvoiceResource($invoice->fresh(['customer.user', 'subscription', 'creator'])),
            ]);
        } catch (\Exception $e) {
            $invoice->update(['delivery_status' => 'failed']);
            \Log::error('Failed to send invoice', [
                'invoice_id' => $id,
                'method' => $method,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'status' => false,
                'message' => 'Failed to send invoice: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark invoice as paid.
     */
    public function markAsPaid(Request $request, $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        
        if (!$invoice->canBePaid()) {
            return response()->json([
                'status' => false,
                'message' => 'This invoice cannot be marked as paid.',
            ], 422);
        }

        $paymentId = $request->get('payment_id');

        // If no existing payment is linked, automatically create a payment entry
        if (!$paymentId) {
            $amount = $invoice->amount_due > 0 ? $invoice->amount_due : (float) $invoice->total;

            $payment = $this->paymentService->create([
                'customer_id' => $invoice->customer_id,
                'invoice_id'  => $invoice->id,
                'amount'      => $amount,
                'status'      => 'paid',
            ]);

            $paymentId = $payment->id;
        }

        $invoice->markAsPaid($paymentId);

        return response()->json([
            'status' => true,
            'message' => 'Invoice marked as paid.',
            'data' => new InvoiceResource($invoice->fresh(['customer.user', 'subscription', 'creator'])),
        ]);
    }

    /**
     * Cancel an invoice.
     */
    public function cancel($id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        
        if ($invoice->isPaid()) {
            return response()->json([
                'status' => false,
                'message' => 'Paid invoices cannot be cancelled.',
            ], 422);
        }

        $invoice->cancel();

        return response()->json([
            'status' => true,
            'message' => 'Invoice cancelled.',
            'data' => new InvoiceResource($invoice->fresh(['customer.user', 'subscription', 'creator'])),
        ]);
    }

    /**
     * Duplicate an invoice.
     */
    public function duplicate($id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        
        $newInvoice = $invoice->replicate([
            'invoice_number',
            'status',
            'sent_at',
            'paid_at',
            'payment_id',
        ]);

        $newInvoice->invoice_number = Invoice::generateInvoiceNumber();
        $newInvoice->status = 'unpaid';
        $newInvoice->delivery_status = 'draft';
        $newInvoice->issue_date = now();
        $newInvoice->due_date = now()->addDays(30);
        $newInvoice->created_by = auth()->id();
        $newInvoice->save();

        $newInvoice->load(['customer.user', 'subscription', 'creator']);

        return response()->json([
            'status' => true,
            'message' => 'Invoice duplicated successfully.',
            'data' => new InvoiceResource($newInvoice),
        ], 201);
    }

    /**
     * Download invoice as PDF.
     */
    public function downloadPdf($id): Response
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->load(['customer.user', 'subscription']);
        
        $pdf = $this->invoiceService->generatePdf($invoice);

        return response($pdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $invoice->invoice_number . '.pdf"');
    }

    /**
     * Preview invoice as PDF (inline).
     */
    public function previewPdf($id): Response
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->load(['customer.user', 'subscription']);
        
        $pdf = $this->invoiceService->generatePdf($invoice);

        return response($pdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $invoice->invoice_number . '.pdf"');
    }

    /**
     * Get invoice statistics/summary.
     */
    public function statistics(): JsonResponse
    {
        $agg = Invoice::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'unpaid' THEN 1 ELSE 0 END) as unpaid,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
            SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
            SUM(CASE WHEN due_date < NOW() AND status NOT IN ('paid', 'cancelled') THEN 1 ELSE 0 END) as overdue,
            SUM(total) as total_amount,
            SUM(CASE WHEN status = 'paid' THEN total ELSE 0 END) as paid_amount,
            SUM(CASE WHEN status IN ('unpaid', 'overdue', 'partial') THEN total ELSE 0 END) as unpaid_amount,
            SUM(CASE WHEN due_date < NOW() AND status NOT IN ('paid', 'cancelled') THEN total ELSE 0 END) as overdue_amount,
            SUM(CASE WHEN MONTH(issue_date) = ? AND YEAR(issue_date) = ? THEN 1 ELSE 0 END) as this_month,
            SUM(CASE WHEN MONTH(issue_date) = ? AND YEAR(issue_date) = ? THEN total ELSE 0 END) as this_month_amount
        ", [now()->month, now()->year, now()->month, now()->year])
            ->first();

        $stats = [
            'total' => (int) ($agg->total ?? 0),
            'unpaid' => (int) ($agg->unpaid ?? 0),
            'paid' => (int) ($agg->paid ?? 0),
            'partial' => (int) ($agg->partial ?? 0),
            'overdue' => (int) ($agg->overdue ?? 0),
            'cancelled' => (int) ($agg->cancelled ?? 0),
            'total_amount' => (float) ($agg->total_amount ?? 0),
            'paid_amount' => (float) ($agg->paid_amount ?? 0),
            'unpaid_amount' => (float) ($agg->unpaid_amount ?? 0),
            'overdue_amount' => (float) ($agg->overdue_amount ?? 0),
            'this_month' => (int) ($agg->this_month ?? 0),
            'this_month_amount' => (float) ($agg->this_month_amount ?? 0),
        ];

        return response()->json([
            'status' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Generate invoice from subscription.
     */
    public function generateFromSubscription(Request $request): JsonResponse
    {
        $request->validate([
            'subscription_id' => 'required|exists:subscriptions,id',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date',
            'due_days' => 'nullable|integer|min:0|max:365',
        ]);

        try {
            $subscription = \App\Models\Subscription::with('invoices')->findOrFail($request->subscription_id);
            
            // Determine period dates
            $lastInvoice = $subscription->invoices()
                ->whereNotNull('period_end_date')
                ->orderBy('period_end_date', 'desc')
                ->first();
            
            if ($request->has('period_start') && $request->has('period_end')) {
                $periodStart = \Carbon\Carbon::parse($request->period_start);
                $periodEnd = \Carbon\Carbon::parse($request->period_end);
            } elseif ($lastInvoice && $lastInvoice->period_end_date) {
                // Next period starts when last invoice period ends
                $periodStart = $lastInvoice->period_end_date;
                $periodEnd = $periodStart->copy()->addMonth();
            } else {
                // No previous invoice - use subscription dates
                $periodStart = $subscription->end_date 
                    ?? $subscription->start_date 
                    ?? now();
                $periodEnd = $periodStart->copy()->addMonth();
            }

            $invoice = $this->invoiceService->createFromSubscription(
                $request->subscription_id,
                $periodStart,
                $periodEnd,
                $request->get('due_days', 0)
            );

            return response()->json([
                'status' => true,
                'message' => 'Invoice generated from subscription successfully.',
                'data' => new InvoiceResource($invoice->load(['customer.user', 'subscription', 'packageSnapshot', 'creator'])),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to generate invoice: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Generate invoice/receipt from a payment.
     */
    public function generateFromPayment(Request $request): JsonResponse
    {
        $request->validate([
            'payment_id' => 'required|exists:payments,id',
        ]);

        try {
            $invoice = $this->invoiceService->createFromPayment($request->payment_id);

            return response()->json([
                'status' => true,
                'message' => 'Invoice generated from payment successfully.',
                'data' => new InvoiceResource($invoice->load(['customer.user', 'subscription', 'payment', 'creator'])),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to generate invoice: ' . $e->getMessage(),
            ], 422);
        }
    }
}

