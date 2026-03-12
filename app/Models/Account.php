<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Account Model
 * 
 * Represents a collection account for an employee who can collect payments.
 */
class Account extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'account_number',
        'opening_balance',
        'current_balance',
        'status',
        'activated_at',
        'notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'activated_at' => 'datetime',
    ];

    /**
     * Get the employee that owns this account.
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get all payments collected through this account.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get total amount collected through this account (only paid payments; refunded excluded).
     */
    public function getTotalCollectionsAttribute(): float
    {
        return (float) $this->payments()->where('status', 'paid')->sum('amount');
    }

    /**
     * Get total collections count.
     */
    public function getTotalCollectionsCountAttribute(): int
    {
        return $this->payments()->count();
    }

    /**
     * Get collections for a specific date range.
     */
    public function getCollectionsForDateRange($startDate, $endDate)
    {
        return $this->payments()
            ->whereBetween('pay_date', [$startDate, $endDate])
            ->get();
    }

    /**
     * Get total collections for a specific date range.
     */
    public function getTotalCollectionsForDateRange($startDate, $endDate): float
    {
        return (float) $this->payments()
            ->whereBetween('pay_date', [$startDate, $endDate])
            ->sum('amount');
    }

    /**
     * Get collections for current month.
     */
    public function getCurrentMonthCollectionsAttribute(): float
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();
        return $this->getTotalCollectionsForDateRange($startOfMonth, $endOfMonth);
    }

    /**
     * Get collections for today.
     */
    public function getTodayCollectionsAttribute(): float
    {
        return (float) $this->payments()
            ->whereDate('pay_date', today())
            ->sum('amount');
    }

    /**
     * Update current balance based on payments.
     */
    public function updateBalance(): void
    {
        $totalCollections = $this->total_collections;
        $this->current_balance = $this->opening_balance + $totalCollections;
        $this->save();
    }

    /**
     * Check if account is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Activate the account.
     */
    public function activate(): void
    {
        $this->status = 'active';
        $this->activated_at = now();
        $this->save();
    }

    /**
     * Suspend the account.
     */
    public function suspend(): void
    {
        $this->status = 'suspended';
        $this->save();
    }

    /**
     * Close the account.
     */
    public function close(): void
    {
        $this->status = 'closed';
        $this->save();
    }
}
