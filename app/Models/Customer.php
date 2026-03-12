<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Customer Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'username',
        'fee_amount',
        'payment_date',
        'panel_id',
        'panel_password',
    ];

    /**
     * Get the user that owns the customer.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();;
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class)->withTrashed();
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latest();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->withTrashed();
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function inventorySales()
    {
        return $this->hasMany(CustomerInventorySale::class, 'customer_id');
    }

    /**
     * Calculate outstanding balance for the customer.
     * Sum of amount due (total - payments applied) for all unpaid/overdue/partial invoices.
     */
    public function getOutstandingBalanceAttribute(): float
    {
        $invoices = $this->invoices()
            ->whereIn('status', ['unpaid', 'overdue', 'partial'])
            ->withSum(['payments as total_paid' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->get();

        return (float) $invoices->sum(function ($inv) {
            $total = (float) $inv->total;
            $paid = (float) ($inv->total_paid ?? 0);
            return max(0, $total - $paid);
        });
    }
}
