<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Employee Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'designation',
    ];

    /**
     * Get the user that owns the employee.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get the account associated with this employee (if any).
     */
    public function account()
    {
        return $this->hasOne(Account::class);
    }

    /**
     * Check if employee has an account.
     */
    public function hasAccount(): bool
    {
        return $this->account()->exists();
    }

    /**
     * Get all payments collected by this employee.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get total amount collected by this employee (only paid payments; refunded excluded).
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
}
