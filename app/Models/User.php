<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * User Model
 *
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 * - The getConnectionName() method handles switching between central and tenant databases
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles, SoftDeletes;

    /**
     * Tenant management permissions that should only exist in central DB
     */
    protected static array $tenantPermissions = [
        'view-tenant', 'create-tenant', 'update-tenant', 'delete-tenant', 'manage-tenants'
    ];

    /**
     * Get the database connection name for the model.
     * Use central connection when there's no tenant context (for super admin).
     */
    public function getConnectionName()
    {
        // If no tenant context, use central database (for super admin)
        if (!tenant()) {
            return 'central';
        }

        // Otherwise, use default connection (tenant database)
        return parent::getConnectionName();
    }


    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */

    protected $guard_name = 'api';
    protected $fillable = [
        // Basic Info
        'name',
        'nic',
        'email',
        'login_id',
        'password',
        'phone',
        'alternative_phone',
        'profile_photo',

        // Location
        'area',
        'address',

        // Role & Status
        'current_role',
        'status',

        // Authentication
        'email_verified_at',
        'last_login_at',
        'last_login_ip',

        // Two-Factor Authentication
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'two_factor_verified_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'password' => 'hashed',
    ];


    public function employee()
    {
        return $this->hasOne(Employee::class)->withTrashed();
    }

    public function customer()
    {
        return $this->hasOne(Customer::class)->withTrashed();
    }

    public function areaRelation()
    {
        return $this->belongsTo(Area::class, 'area');
    }

    /**
     * Get the area name from the area ID
     */
    public function getAreaNameAttribute()
    {
        if (!$this->area) {
            return null;
        }

        // If area is already loaded, use it
        if ($this->relationLoaded('areaRelation')) {
            return $this->areaRelation?->name;
        }

        // Otherwise, fetch it
        $area = Area::find($this->area);
        return $area?->name;
    }

    /**
     * Get all permissions excluding tenant management permissions
     * This ensures tenant users never see tenant management permissions
     */
    public function getTenantPermissions()
    {
        return $this->getAllPermissions()->reject(function ($permission) {
            $name = is_string($permission) ? $permission : $permission->name;
            return in_array($name, self::$tenantPermissions) || str_contains(strtolower($name), 'tenant');
        });
    }

    /**
     * Filter out tenant management permissions from a collection
     */
    public static function excludeTenantPermissions(Collection $permissions): Collection
    {
        return $permissions->reject(function ($permission) {
            $name = is_string($permission) ? $permission : $permission->name;
            return in_array($name, self::$tenantPermissions) || str_contains(strtolower($name), 'tenant');
        });
    }

    public function tenants(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Tenant::class, 'tenant_user', 'user_id', 'tenant_id')
            ->withPivot('role')
            ->withTimestamps();
    }
}
