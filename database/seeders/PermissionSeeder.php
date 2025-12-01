<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = 'api';

        $crudResources = [
            'account',
            'area',
            'communication',
            'complaint',
            'customer',
            'employee',
            'equipment',
            'inventory',
            'invoice',
            'package',
            'payment',
            'plan-addon',
            'subscription',
            'task',
            'user',
        ];

        $crudActions = ['view', 'create', 'update', 'delete'];

        foreach ($crudResources as $resource) {
            foreach ($crudActions as $action) {
                Permission::firstOrCreate(
                    ['name' => "{$action}-{$resource}", 'guard_name' => $guard],
                    ['guard_name' => $guard]
                );
            }
        }

        $dashboardPermissions = [
            'view-dashboard',
            'stats-dashboard',
            'reports-dashboard',
        ];

        foreach ($dashboardPermissions as $permissionName) {
            Permission::firstOrCreate(
                ['name' => $permissionName, 'guard_name' => $guard],
                ['guard_name' => $guard]
            );
        }

        $settingsPermissions = [
            'view-setting',
            'update-setting',
            'roles-settings',
        ];

        foreach ($settingsPermissions as $permissionName) {
            Permission::firstOrCreate(
                ['name' => $permissionName, 'guard_name' => $guard],
                ['guard_name' => $guard]
            );
        }

        Permission::firstOrCreate(
            ['name' => 'can-edit', 'guard_name' => $guard],
            ['guard_name' => $guard]
        );

        // NOTE: Tenant management permissions (view-tenant, create-tenant, etc.)
        // should NEVER be created in tenant databases. They are ONLY for the
        // central database and super-admin users. Tenant users should never
        // have the ability to manage tenants.
    }
}
