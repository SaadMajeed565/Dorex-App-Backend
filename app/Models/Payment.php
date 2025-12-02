<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Payment Model
 *
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Payment extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'customer_id',
        'employee_id',
        'account_id',
        'subscription_id',
        'amount',
        'balance_after',
        'discount',
        'late_fee',
        // 'payment_mode_id', // uncomment if you re-enable this field
        'slip_no',
        'pay_date',
        'status',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected $casts = [
        'pay_date' => 'date',
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'discount' => 'decimal:2',
        'late_fee' => 'decimal:2',
    ];

    /**
     * Relationships
     */

    // Customer who made the payment
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Employee (collector) who received the payment
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    // Account through which payment was collected
    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    // Related subscription (if any)
    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    // Invoice generated from this payment
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    // Check if payment has an invoice
    public function hasInvoice(): bool
    {
        return $this->invoice()->exists();
    }

    // Payment mode (if you re-enable it in migration)
    // public function paymentMode()
    // {
    //     return $this->belongsTo(PaymentMode::class);
    // }
}
