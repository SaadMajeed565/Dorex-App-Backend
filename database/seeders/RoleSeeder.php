<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = 'api';

        // Get all permissions
        $allPermissions = Permission::where('guard_name', $guard)->get();

        // 1. Admin Role - All permissions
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
        $areaManagerPermissions = Permission::where('guard_name', $guard)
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
    }
}
