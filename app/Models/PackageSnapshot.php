<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PackageSnapshot Model
 * 
 * Stores versioned snapshots of package data to avoid duplication.
 * When a package is updated, a new snapshot is created and used for future billing periods.
 */
class PackageSnapshot extends Model
{
    protected $fillable = [
        'package_id',
        'version',
        'effective_from',
        'effective_to',
        'name',
        'company_name',
        'description',
        'speed',
        'purchase_price',
        'sale_price',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'purchase_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
    ];

    // ---------------------------
    // Relationships
    // ---------------------------

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    // ---------------------------
    // Scopes
    // ---------------------------

    /**
     * Get active snapshot (no effective_to date)
     */
    public function scopeActive($query)
    {
        return $query->whereNull('effective_to');
    }

    /**
     * Get snapshot for a specific package
     */
    public function scopeForPackage($query, $packageId)
    {
        return $query->where('package_id', $packageId);
    }

    /**
     * Get snapshot active on a specific date
     */
    public function scopeActiveOn($query, $date)
    {
        return $query->where('effective_from', '<=', $date)
            ->where(function($q) use ($date) {
                $q->whereNull('effective_to')
                  ->orWhere('effective_to', '>=', $date);
            });
    }

    // ---------------------------
    // Helpers
    // ---------------------------

    /**
     * Check if this snapshot is currently active
     */
    public function isActive(): bool
    {
        return is_null($this->effective_to);
    }
}
