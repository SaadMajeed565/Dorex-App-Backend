<?php

namespace App\Services;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
     */
    protected function clearPermissionCacheForRole(Role $role): void
    {
        // Clear the general permission cache
        // This will clear all cached permissions and roles
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        
        // Get all users with this role and refresh their permission cache
        // This ensures that getAllPermissions() will return fresh data
        $users = User::role($role->name)->get();
        
        foreach ($users as $user) {
            // Force refresh the user's permissions by clearing any cached data
            // The next call to getAllPermissions() will fetch fresh data from the database
            $user->load('roles.permissions');
        }
    }
}

