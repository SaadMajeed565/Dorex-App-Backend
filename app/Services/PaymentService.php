<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Exception;

class PaymentService
{
    /**
     * Create a new payment record.
     */
    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            // If employee_id is provided, automatically link to account if it exists
            $accountId = null;
            if (!empty($data['account_id'])) {
                $accountId = $data['account_id'];
            } elseif (!empty($data['employee_id'])) {
                $account = Account::where('employee_id', $data['employee_id'])
                    ->where('status', 'active')
                    ->first();
                if ($account) {
                    $accountId = $account->id;
                }
            }

            $payment = Payment::create([
                'customer_id'     => $data['customer_id'],
                'employee_id'     => $data['employee_id'] ?? null,
                'account_id'      => $accountId,
                'subscription_id' => $data['subscription_id'] ?? null,
                'amount'          => $data['amount'],
                'balance_after'   => $data['balance_after'] ?? 0,
                'discount'        => $data['discount'] ?? 0,
                'late_fee'        => $data['late_fee'] ?? 0,
                // 'payment_mode_id' => $data['payment_mode_id'] ?? null, // uncomment if you add this field later
                'slip_no'         => $data['slip_no'] ?? null,
                'pay_date'        => $data['pay_date'] ?? now(),
                'status'          => $data['status'] ?? 'paid',
            ]);

            // Update account balance if payment is linked to an account
            if ($accountId) {
                $account = Account::find($accountId);
                if ($account) {
                    $account->updateBalance();
                }
            }

            return $payment;
        });
    }

    /**
     * Update an existing payment record.
     */
    public function update(Payment $payment, array $data): Payment
    {
        $oldAccountId = $payment->account_id;

        // Handle account linking if employee_id is updated
        $accountId = $data['account_id'] ?? $payment->account_id;
        if (empty($accountId) && !empty($data['employee_id'])) {
            $account = Account::where('employee_id', $data['employee_id'])
                ->where('status', 'active')
                ->first();
            if ($account) {
                $accountId = $account->id;
            }
        }

        $payment->fill([
            'customer_id'     => $data['customer_id'] ?? $payment->customer_id,
            'employee_id'     => $data['employee_id'] ?? $payment->employee_id,
            'account_id'      => $accountId,
            'subscription_id' => $data['subscription_id'] ?? $payment->subscription_id,
            'amount'          => $data['amount'] ?? $payment->amount,
            'balance_after'   => $data['balance_after'] ?? $payment->balance_after,
            'discount'        => $data['discount'] ?? $payment->discount,
            'late_fee'        => $data['late_fee'] ?? $payment->late_fee,
            // 'payment_mode_id' => $data['payment_mode_id'] ?? $payment->payment_mode_id, // optional
            'slip_no'         => $data['slip_no'] ?? $payment->slip_no,
            'pay_date'        => $data['pay_date'] ?? $payment->pay_date,
            'status'          => $data['status'] ?? $payment->status,
        ])->save();

        // Update account balances for old and new accounts
        if ($oldAccountId && $oldAccountId != $accountId) {
            $oldAccount = Account::find($oldAccountId);
            if ($oldAccount) {
                $oldAccount->updateBalance();
            }
        }
        if ($accountId) {
            $account = Account::find($accountId);
            if ($account) {
                $account->updateBalance();
            }
        }

        return $payment;
    }

    /**
     * Delete a payment (soft delete enabled).
     */
    public function delete(Payment $payment): bool
    {
        return $payment->delete();
    }

    /**
     * Restore a soft-deleted payment.
     */
    public function restore(Payment $payment): Payment
    {
        $payment->restore();
        return $payment;
    }

    /**
     * Toggle a refund or reversal flag (example use case).
     * Optional feature — you can remove or modify this.
     */
    public function toggleRefund(Payment $payment): Payment
    {
        if (!property_exists($payment, 'is_refunded')) {
            throw new Exception("Refund toggle not supported: 'is_refunded' column missing.");
        }

        $payment->is_refunded = !$payment->is_refunded;
        $payment->save();

        return $payment;
    }
}
