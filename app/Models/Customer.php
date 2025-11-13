<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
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

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Calculate outstanding balance for the customer
     */
    public function getOutstandingBalanceAttribute(): float
    {
        $totalPayments = $this->payments()->sum('amount');
        $totalSubscriptions = $this->subscriptions()
            ->where('status', 'active')
            ->get()
            ->sum(function ($subscription) {
                return $subscription->package_snapshot['sale_price'] ?? 0;
            });
        
        return max(0, $totalSubscriptions - $totalPayments);
    }
}
