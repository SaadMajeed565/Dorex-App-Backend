<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Package Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Package extends Model
{
    // use SoftDeletes;

    protected $fillable = [
        'company_name',
        'name',
        'description',
        'speed',
        'purchase_price',
        'sale_price',
        'is_active',
    ];

    /**
     * Relationships
     */
    public function snapshots()
    {
        return $this->hasMany(PackageSnapshot::class);
    }

    /**
     * Get the current active snapshot
     */
    public function activeSnapshot()
    {
        return $this->hasOne(PackageSnapshot::class)
            ->whereNull('effective_to')
            ->latest('version');
    }
}
