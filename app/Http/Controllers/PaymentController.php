<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\PaymentRequest;
use App\Http\Resources\Payment\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['customer', 'employee', 'account.employee.user', 'invoice.subscription']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer.user', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                })->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $perPage = $request->get('per_page', 15);
        $paginator = $query->latest()->paginate($perPage);

        return response()->json([
            'status'   => true,
            'payments' => PaymentResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    /**
     * Store a newly created payment.
     */
    public function store(PaymentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $payment = DB::transaction(function () use ($validated) {
            return $this->paymentService->create($validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Payment created successfully',
            'payment' => new PaymentResource($payment->load(['customer', 'employee', 'account.employee.user', 'invoice.subscription'])),
        ], 201);
    }

    /**
     * Display the specified payment.
     */
    public function show($id): JsonResponse
    {
        $payment = Payment::findOrFail($id);
        $payment->load(['customer', 'employee', 'account.employee.user', 'invoice.subscription']);

        return response()->json([
            'status' => true,
            'message' => 'Payment retrieved successfully',
            'payment' => new PaymentResource($payment),
        ]);
    }

    /**
     * Update the specified payment.
     */
    public function update(PaymentRequest $request, $id): JsonResponse
    {
        $payment = Payment::findOrFail($id);
        $validated = $request->validated();

        $payment = DB::transaction(function () use ($payment, $validated) {
            return $this->paymentService->update($payment, $validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Payment updated successfully',
            'payment' => new PaymentResource($payment->load(['customer', 'employee', 'account.employee.user', 'invoice.subscription'])),
        ]);
    }

    /**
     * Soft delete the specified payment.
     */
    public function destroy($id): JsonResponse
    {
        $payment = Payment::with('invoice')->findOrFail($id);
        $accountId = $payment->account_id;
        $invoice = $payment->invoice;

        DB::transaction(function () use ($payment, $accountId, $invoice) {
            $payment->delete();

            // Recalculate invoice status (only paid payments count; soft-deleted excluded)
            if ($invoice) {
                $totalPaid = (float) $invoice->payments()->where('status', 'paid')->sum('amount');
                $total = (float) $invoice->total;
                if ($totalPaid <= 0) {
                    $invoice->update([
                        'status' => $invoice->due_date && $invoice->due_date->isPast() ? 'overdue' : 'unpaid',
                        'payment_id' => null,
                        'paid_at' => null,
                    ]);
                } elseif ($totalPaid < $total) {
                    $invoice->update(['status' => 'partial', 'payment_id' => null, 'paid_at' => null]);
                }
            }

            if ($accountId) {
                $account = \App\Models\Account::find($accountId);
                if ($account) {
                    $account->updateBalance();
                }
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Payment deleted successfully',
        ]);
    }

    /**
     * List soft-deleted payments.
     */
    public function trashed(): JsonResponse
    {
        $payments = Payment::onlyTrashed()->with(['customer', 'employee', 'account.employee.user', 'invoice.subscription'])->get();

        return response()->json([
            'status' => true,
            'payments' => PaymentResource::collection($payments),
        ]);
    }

    /**
     * Restore a soft-deleted payment.
     */
    public function restore($id): JsonResponse
    {
        $payment = Payment::onlyTrashed()->with(['customer', 'employee', 'account.employee.user', 'invoice.subscription'])->findOrFail($id);

        DB::transaction(function () use ($payment) {
            $payment->restore();
            // Reapply payment to invoice and recalc status
            $invoice = $payment->invoice;
            if ($invoice) {
                $totalPaid = (float) $invoice->payments()->where('status', 'paid')->sum('amount');
                $total = (float) $invoice->total;
                if ($totalPaid >= $total) {
                    $invoice->markAsPaid($payment->id);
                    $invoice->update(['paid_at' => $payment->pay_date ?? now()]);
                } elseif ($totalPaid > 0) {
                    $invoice->update(['status' => 'partial']);
                }
            }
            if ($payment->account_id) {
                $account = \App\Models\Account::find($payment->account_id);
                if ($account) {
                    $account->updateBalance();
                }
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Payment restored successfully',
            'payment' => new PaymentResource($payment),
        ]);
    }

    /**
     * Permanently delete a soft-deleted payment.
     */
    public function forceDelete($id): JsonResponse
    {
        $payment = Payment::onlyTrashed()->with(['customer', 'employee', 'invoice'])->findOrFail($id);
        $accountId = $payment->account_id;
        $invoice = $payment->invoice;

        DB::transaction(function () use ($payment, $accountId, $invoice) {
            $payment->forceDelete();

            if ($invoice) {
                $totalPaid = (float) $invoice->payments()->where('status', 'paid')->sum('amount');
                $total = (float) $invoice->total;
                if ($totalPaid <= 0) {
                    $invoice->update([
                        'status' => $invoice->due_date && $invoice->due_date->isPast() ? 'overdue' : 'unpaid',
                        'payment_id' => null,
                        'paid_at' => null,
                    ]);
                } elseif ($totalPaid < $total) {
                    $invoice->update(['status' => 'partial', 'payment_id' => null, 'paid_at' => null]);
                }
            }

            if ($accountId) {
                $account = \App\Models\Account::find($accountId);
                if ($account) {
                    $account->updateBalance();
                }
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Payment permanently deleted',
        ]);
    }
}
