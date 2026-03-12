<?php

namespace App\Services;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class RoleService
{
    /**
     * Create a new role with optional permissions.
     */
    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => $data['guard_name'] ?? 'api',
            ]);

            // Sync permissions if provided
            if (isset($data['permissions']) && is_array($data['permissions'])) {
                $permissions = Permission::whereIn('id', $data['permissions'])->get();

                // Filter out tenant management permissions - tenant users should never have these
                $permissions = User::excludeTenantPermissions($permissions);

                $role->syncPermissions($permissions);

                // Clear permission cache for all users with this role
                $this->clearPermissionCacheForRole($role);
            }

            return $role->load('permissions');
        });
    }

    /**
     * Update an existing role.
     */
    public function update(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            $role->update([
                'name' => $data['name'] ?? $role->name,
                'guard_name' => $data['guard_name'] ?? $role->guard_name,
            ]);

            // Sync permissions if provided
            if (isset($data['permissions']) && is_array($data['permissions'])) {
                $permissions = Permission::whereIn('id', $data['permissions'])->get();

                // Filter out tenant management permissions - tenant users should never have these
                $permissions = User::excludeTenantPermissions($permissions);

                $role->syncPermissions($permissions);

                // Clear permission cache for all users with this role
                $this->clearPermissionCacheForRole($role);
            }

            return $role->fresh()->load('permissions');
        });
    }

    /**
     * Delete a role.
     */
    public function delete(Role $role): bool
    {
        return DB::transaction(function () use ($role) {
            // Clear permission cache for all users with this role before deleting
            $this->clearPermissionCacheForRole($role);

            // Remove all permissions from the role before deleting
            $role->permissions()->detach();

            return $role->delete();
        });
    }

    /**
     * Sync permissions to a role.
     */
    public function syncPermissions(Role $role, array $permissionIds): Role
    {
        return DB::transaction(function () use ($role, $permissionIds) {
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            // Filter out tenant management permissions - tenant users should never have these
            $permissions = User::excludeTenantPermissions($permissions);

            $role->syncPermissions($permissions);

            // Clear permission cache for all users with this role
            $this->clearPermissionCacheForRole($role);

            return $role->fresh()->load('permissions');
        });
    }

    /**
     * Clear permission cache for all users who have the given role.
     * This ensures that when permissions are updated on a role,
     * users with that role will see the updated permissions immediately.
     *
     * This is critical because users inherit permissions from their roles,
     * and getAllPermissions() must return fresh data including role permissions.
     * 
     * IMPORTANT: This method is tenant-aware. The cache operations will
     * automatically use tenant-specific cache keys:
     * - For Redis/Memcached: CacheTenancyBootstrapper uses tags
     * - For file/database cache: AppServiceProvider adds tenant prefix (CacheTenancyBootstrapper is disabled)
     */
    protected function clearPermissionCacheForRole(Role $role): void
    {
        try {
            // Clear the general permission cache first
            // This clears Spatie Permission's internal cache
            // The PermissionRegistrar's forgetCachedPermissions() is tenant-aware
            // when used within tenant context
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        } catch (\Exception $e) {
            // If cache tags are not supported (file/database cache), 
            // forgetCachedPermissions() might fail. Fall back silently.
            // This is safe because we're using tenant-aware cache prefix.
        }

        // Get all users with this role
        $users = User::role($role->name)->get();

        // Clear cache for each user to ensure they get fresh permissions
        foreach ($users as $user) {
            // Reload the user's roles and their permissions
            // This ensures the relationship is fresh
            $user->load('roles.permissions');

            // Force clear any cached permission data for this specific user
            // Spatie Permission may cache per-user, so we need to ensure it's cleared
            $user->refresh();
        }

        // Clear Laravel's general cache as well to be thorough
        // This cache key will be tenant-aware:
        // - For Redis/Memcached: CacheTenancyBootstrapper tags
        // - For file/database: tenant prefix from AppServiceProvider
        Cache::forget('spatie.permission.cache');
    }
}

