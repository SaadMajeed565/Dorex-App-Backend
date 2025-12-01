<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * IMPORTANT: This seeder creates ONLY tenant-specific permissions.
     */
    public function run(): void
    {
        $guard = 'api';
        $this->ensureTenantContext();

        // Create CRUD permissions
        $resources = ['account', 'area', 'communication', 'complaint', 'customer', 'employee',
                     'equipment', 'inventory', 'invoice', 'package', 'payment', 'plan-addon',
                     'subscription', 'task', 'user'];
        $actions = ['view', 'create', 'update', 'delete'];

        foreach ($resources as $resource) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(
                    ['name' => "{$action}-{$resource}", 'guard_name' => $guard],
                    ['guard_name' => $guard]
                );
            }
        }

        // Create other permissions
        foreach (['view-dashboard', 'stats-dashboard', 'reports-dashboard',
                  'view-setting', 'update-setting', 'roles-settings', 'can-edit'] as $name) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => $guard],
                ['guard_name' => $guard]
            );
        }

        $this->cleanupTenantPermissions($guard);
    }

    protected function ensureTenantContext(): void
    {
        $db = DB::connection()->getDatabaseName();
        if (DB::getDefaultConnection() === 'central' || !str_starts_with($db, 'tenant')) {
            throw new \Exception("PermissionSeeder should ONLY run on tenant databases. Current: {$db}");
        }
    }

    protected function cleanupTenantPermissions(string $guard): void
    {
        $tenantPerms = Permission::where('guard_name', $guard)
            ->where(function ($q) {
                foreach (['view-tenant', 'create-tenant', 'update-tenant', 'delete-tenant', 'manage-tenants'] as $p) {
                    $q->orWhere('name', $p);
                }
            })
            ->orWhere('name', 'like', '%tenant%')
            ->get();

        foreach ($tenantPerms as $perm) {
            DB::table('role_has_permissions')->where('permission_id', $perm->id)->delete();
            DB::table('model_has_permissions')->where('permission_id', $perm->id)->delete();
            $perm->delete();
        }
    }
}
