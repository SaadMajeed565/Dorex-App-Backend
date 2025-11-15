<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PlanAddon Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class PlanAddon extends Model
{
    protected $fillable = [
        'package_id',
        'name',
        'price',
        'description',
    ];
}
