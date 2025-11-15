<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

/**
 * Super Admin Seeder
 * 
 * This seeder is ONLY for CENTRAL database.
 * It creates the super-admin user with tenant management permissions.
 */
class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * This seeder is ONLY for CENTRAL database.
     * It creates super-admin user with tenant management permissions.
     */
    public function run(): void
    {
        // Seed only tenant management permissions (not tenant-specific permissions)
        $this->call(CentralPermissionSeeder::class);

        // Use central database connection
        DB::connection('central')->beginTransaction();

        try {
            // Check if super admin already exists
            $existingUser = DB::connection('central')->table('users')
                ->where('email', 'admin@dorex.com')
                ->orWhere('login_id', 'superadmin')
                ->first();

            if ($existingUser) {
                $userId = $existingUser->id;
                // Update existing user
                DB::connection('central')->table('users')
                    ->where('id', $userId)
                    ->update([
                        'name' => 'Super Admin',
                        'password' => Hash::make('admin@123'),
                        'current_role' => 'super-admin',
                        'status' => 'active',
                        'email_verified_at' => now(),
                        'updated_at' => now(),
                    ]);
                $this->command->info('Super Admin updated!');
            } else {
                // Create super admin user
                $userId = DB::connection('central')->table('users')->insertGetId([
                    'name' => 'Super Admin',
                    'email' => 'admin@dorex.com',
                    'login_id' => 'superadmin',
                    'password' => Hash::make('admin@123'),
                    'nic' => '000000000000',
                    'phone' => '0000000000',
                    'current_role' => 'super-admin',
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->command->info('Super Admin created!');
            }

            // Assign super-admin role (create if doesn't exist)
            // Use central connection for Role/Permission models
            $guard = 'api';
            
            $superAdminRole = Role::on('central')->firstOrCreate(
                ['name' => 'super-admin'],
                ['guard_name' => $guard]
            );

            // Give super-admin all permissions (only tenant management permissions in central DB)
            $allPermissions = Permission::on('central')->where('guard_name', $guard)->get();
            if ($allPermissions->count() > 0) {
                $superAdminRole->syncPermissions($allPermissions);
            }

            // Remove existing role assignments for this user
            DB::connection('central')->table('model_has_roles')
                ->where('model_id', $userId)
                ->where('model_type', 'App\Models\User')
                ->delete();

            // Assign role to user using model_has_roles table
            DB::connection('central')->table('model_has_roles')->insert([
                'role_id' => $superAdminRole->id,
                'model_type' => 'App\Models\User',
                'model_id' => $userId,
            ]);

            DB::connection('central')->commit();

            $this->command->info('Super Admin seeded successfully!');
            $this->command->info('Email: admin@dorex.com');
            $this->command->info('Password: admin@123');
            $this->command->warn('⚠️  Please change the password after first login!');

        } catch (\Exception $e) {
            DB::connection('central')->rollBack();
            $this->command->error('Error creating super admin: ' . $e->getMessage());
            throw $e;
        }
    }
}

