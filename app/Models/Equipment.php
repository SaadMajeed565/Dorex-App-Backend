<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Equipment Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Equipment extends Model
{
    use HasFactory;
    protected $table = 'equipments';

    protected $fillable = [
        'name',
        'type',
        'brand',
        'model_no',
        'serial_no',
        'mac_address',
        'firmware_version',
        'status',
        'notes',
    ];

    /**
     * Scope: Filter by status
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Example Accessor: Get full display name
     * (e.g. "Huawei OLT-01 (HOLT1234)")
     */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->brand} {$this->name} ({$this->serial_no})";
    }

    /**
     * Example Relationship (future use)
     * If you later add an equipment_deployments or equipment_sales table
     */
    // public function deployments()
    // {
    //     return $this->hasMany(EquipmentDeployment::class);
    // }
}
