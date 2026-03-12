<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Subscription Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'package_id',
        'supervisor_id',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // ---------------------------
    // Relationships
    // ---------------------------

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * Payments for this subscription (via invoices). Payments table has invoice_id, not subscription_id.
     */
    public function payments()
    {
        return $this->hasManyThrough(Payment::class, Invoice::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get invoices for this subscription (each invoice represents a billing period)
     */
    public function billingInvoices()
    {
        return $this->hasMany(Invoice::class)
            ->whereNotNull('period_start_date')
            ->orderBy('period_start_date', 'desc');
    }

    /**
     * Get the current/upcoming invoice (latest unpaid invoice)
     */
    public function currentInvoice()
    {
        return $this->hasOne(Invoice::class)
            ->whereIn('status', ['unpaid', 'overdue', 'partial'])
            ->where('period_end_date', '>=', now())
            ->latest('period_start_date');
    }

    // ---------------------------
    // Scopes & Helpers
    // ---------------------------

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isExpired(): bool
    {
        return $this->end_date && now()->greaterThan($this->end_date);
    }

    public function canBeRenewed(): bool
    {
        return $this->isActive() || $this->isExpired();
    }
}
