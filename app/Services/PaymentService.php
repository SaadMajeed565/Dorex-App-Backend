<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Payment;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Exception;

class PaymentService
{
    /**
     * Create a new payment record.
     * Automatically links to invoice if subscription_period_id is provided.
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

            // Payments are based on invoices only
            $invoice = !empty($data['invoice_id']) ? Invoice::find($data['invoice_id']) : null;

            $payment = Payment::create([
                'customer_id'     => $data['customer_id'],
                'employee_id'     => $data['employee_id'] ?? null,
                'account_id'      => $accountId,
                'invoice_id'      => $invoice?->id,
                'amount'          => $data['amount'],
                'balance_after'   => $data['balance_after'] ?? 0,
                'discount'        => $data['discount'] ?? 0,
                'late_fee'        => $data['late_fee'] ?? 0,
                'slip_no'         => $data['slip_no'] ?? null,
                'pay_date'        => $data['pay_date'] ?? now(),
                'status'          => $data['status'] ?? 'paid',
            ]);

            // Update invoice status from sum of paid-only payments (refunded do not count)
            if ($invoice) {
                $totalPaid = (float) $invoice->payments()->where('status', 'paid')->sum('amount');
                $total = (float) $invoice->total;
                if ($totalPaid >= $total) {
                    $invoice->markAsPaid($payment->id);
                    $invoice->update(['paid_at' => $payment->pay_date ?? now()]);
                    if ($invoice->subscription_id && $invoice->period_end_date) {
                        $subscription = \App\Models\Subscription::find($invoice->subscription_id);
                        if ($subscription) {
                            $subscription->end_date = $invoice->period_end_date;
                            $subscription->save();
                        }
                    }
                } elseif ($totalPaid > 0) {
                    $invoice->update(['status' => 'partial']);
                }
            }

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
            'invoice_id'      => $data['invoice_id'] ?? $payment->invoice_id,
            'amount'          => $data['amount'] ?? $payment->amount,
            'balance_after'   => $data['balance_after'] ?? $payment->balance_after,
            'discount'        => $data['discount'] ?? $payment->discount,
            'late_fee'        => $data['late_fee'] ?? $payment->late_fee,
            'slip_no'         => $data['slip_no'] ?? $payment->slip_no,
            'pay_date'        => $data['pay_date'] ?? $payment->pay_date,
            'status'          => $data['status'] ?? $payment->status,
        ])->save();

        // Recalculate linked invoice status (only paid payments count)
        $invoice = $payment->invoice;
        if ($invoice) {
            $totalPaid = (float) $invoice->payments()->where('status', 'paid')->sum('amount');
            $total = (float) $invoice->total;
            if ($totalPaid >= $total) {
                $invoice->markAsPaid($payment->status === 'paid' ? $payment->id : null);
                $invoice->update(['paid_at' => $payment->pay_date ?? now()]);
            } elseif ($totalPaid > 0) {
                $invoice->update(['status' => 'partial', 'payment_id' => null, 'paid_at' => null]);
            } else {
                $invoice->update([
                    'status' => $invoice->due_date && $invoice->due_date->isPast() ? 'overdue' : 'unpaid',
                    'payment_id' => null,
                    'paid_at' => null,
                ]);
            }
        }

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
