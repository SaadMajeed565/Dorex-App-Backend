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
    public function index(): JsonResponse
    {
        $payments = Payment::with(['customer', 'employee', 'account.employee.user', 'subscription', 'invoice'])->get();

        return response()->json([
            'status' => true,
            'payments' => PaymentResource::collection($payments),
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
            'payment' => new PaymentResource($payment->load(['customer', 'employee', 'account.employee.user', 'subscription', 'invoice'])),
        ], 201);
    }

    /**
     * Display the specified payment.
     */
    public function show($id): JsonResponse
    {
        $payment = Payment::findOrFail($id);
        $payment->load(['customer', 'employee', 'account.employee.user', 'subscription', 'invoice']);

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
            'payment' => new PaymentResource($payment->load(['customer', 'employee', 'account.employee.user', 'subscription', 'invoice'])),
        ]);
    }

    /**
     * Soft delete the specified payment.
     */
    public function destroy($id): JsonResponse
    {
        $payment = Payment::findOrFail($id);
        $accountId = $payment->account_id;

        DB::transaction(function () use ($payment, $accountId) {
            $payment->delete();

            // Update account balance after payment deletion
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
        $payments = Payment::onlyTrashed()->with(['customer', 'employee', 'account.employee.user', 'subscription', 'invoice'])->get();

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
        $payment = Payment::onlyTrashed()->with(['customer', 'employee', 'account.employee.user', 'subscription', 'invoice'])->findOrFail($id);

        DB::transaction(function () use ($payment) {
            $payment->restore();
            // Update account balance after restoration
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
        $payment = Payment::onlyTrashed()->with(['customer', 'employee', 'subscription', 'invoice'])->findOrFail($id);

        DB::transaction(function () use ($payment) {
            $payment->forceDelete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Payment permanently deleted',
        ]);
    }
}
