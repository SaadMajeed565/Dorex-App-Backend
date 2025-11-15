<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

/**
 * Central Permission Seeder
 * 
 * This seeder is ONLY for CENTRAL database.
 * It seeds ONLY tenant management permissions for super-admin.
 * 
 * Tenant-specific permissions (view-customer, create-payment, etc.) 
 * are seeded in tenant databases via PermissionSeeder.
 */
class CentralPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = 'api';

        // Only tenant management permissions for central/super-admin
        $tenantPermissions = [
            'view-tenant',
            'create-tenant',
            'update-tenant',
            'delete-tenant',
            'manage-tenants', // Master permission for all tenant operations
        ];

        foreach ($tenantPermissions as $permissionName) {
            // Use central connection for all permission operations
            Permission::on('central')->firstOrCreate(
                ['name' => $permissionName, 'guard_name' => $guard],
                ['guard_name' => $guard]
            );
        }
    }
}

