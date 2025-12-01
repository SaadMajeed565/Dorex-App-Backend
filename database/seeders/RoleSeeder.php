<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = 'api';

        // Get all permissions EXCEPT tenant management permissions
        // Tenant users should NEVER have tenant management permissions
        $allPermissions = Permission::where('guard_name', $guard)
            ->where('name', 'not like', '%tenant%')
            ->where('name', '!=', 'manage-tenants')
            ->get();

        // 1. Admin Role - All permissions (except tenant management)
        // Tenant admin should have all tenant-specific permissions but NOT tenant management
        $adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['guard_name' => $guard]
        );
        $adminRole->syncPermissions($allPermissions);

        // 2. Area Manager Role - View and update permissions for area-related operations
        $areaManagerRole = Role::firstOrCreate(
            ['name' => 'area manager'],
            ['guard_name' => $guard]
        );
        
        // Area managers can view everything and update area-related resources
        // Exclude tenant management permissions
        $areaManagerPermissions = Permission::where('guard_name', $guard)
            ->where('name', 'not like', '%tenant%')
            ->where('name', '!=', 'manage-tenants')
            ->where(function ($query) {
                // All view permissions
                $query->where('name', 'like', 'view-%')
                    // Update permissions for area-related resources
                    ->orWhere('name', 'like', 'update-area')
                    ->orWhere('name', 'like', 'update-customer')
                    ->orWhere('name', 'like', 'update-subscription')
                    ->orWhere('name', 'like', 'update-payment')
                    ->orWhere('name', 'like', 'update-complaint')
                    // Create permissions for complaints and payments
                    ->orWhere('name', 'like', 'create-complaint')
                    ->orWhere('name', 'like', 'create-payment');
            })
            ->get();
        
        $areaManagerRole->syncPermissions($areaManagerPermissions);

        // 3. Data Entry Person Role - Create and update permissions, view permissions, no delete
        $dataEntryRole = Role::firstOrCreate(
            ['name' => 'data entry person'],
            ['guard_name' => $guard]
        );
        
        $dataEntryPermissions = Permission::where('guard_name', $guard)
            ->where('name', 'not like', '%tenant%')
            ->where('name', '!=', 'manage-tenants')
            ->where(function ($query) {
                $query->where('name', 'like', 'view-%')
                    ->orWhere('name', 'like', 'create-%')
                    ->orWhere('name', 'like', 'update-%');
            })
            ->where('name', 'not like', 'delete-%')
            ->get();
        
        $dataEntryRole->syncPermissions($dataEntryPermissions);

        // 4. Ground Worker/Employee Role - Limited view permissions only
        $groundWorkerRole = Role::firstOrCreate(
            ['name' => 'ground worker'],
            ['guard_name' => $guard]
        );
        
        $groundWorkerPermissions = Permission::where('guard_name', $guard)
            ->whereIn('name', [
                'view-equipment',
                'view-area',
                'view-customer',
                'view-subscription',
                'view-payment',
                'view-complaint',
            ])
            ->get();
        
        $groundWorkerRole->syncPermissions($groundWorkerPermissions);
        
        // Clear permission cache after assigning permissions to roles
        // This ensures users with these roles will see the updated permissions immediately
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        
        // Clear cache for all users to ensure they get fresh permissions
        // This is important when seeding for the first time or re-seeding
        $this->command->info('Clearing permission cache for all users...');
        $users = User::all();
        foreach ($users as $user) {
            // Force refresh by reloading roles and permissions
            $user->load('roles.permissions');
        }
        $this->command->info('Permission cache cleared successfully.');
    }
}
