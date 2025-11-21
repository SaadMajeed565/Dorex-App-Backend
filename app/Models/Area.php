<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Area Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Area extends Model
{
    protected $fillable = [
        'name',
        'code',
        'parent_area_id',
        'coverage_map',
        'status',
        'infrastructure',
        'manager',
    ];

    protected $casts = [
        'coverage_map' => 'array',
    ];

    public function parent()
    {
        return $this->belongsTo(Area::class, 'parent_area_id');
    }

    public function children()
    {
        return $this->hasMany(Area::class, 'parent_area_id');
    }

    public function customers()
    {
        return $this->hasManyThrough(
            Customer::class,  // Final related model
            User::class,      // Intermediate model
            'area',           // Foreign key on users table linking to areas.id
            'user_id',        // Foreign key on customers table linking to users.id
            'id',             // Local key on areas table
            'id'              // Local key on users table
        )->withTrashed(); // optional, if you use SoftDeletes
    }


}
