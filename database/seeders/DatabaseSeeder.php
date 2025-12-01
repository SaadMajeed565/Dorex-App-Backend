<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the tenant database.
     *
     * ⚠️ IMPORTANT: This seeder is ONLY for TENANT databases!
     * It should NEVER be run on the central database.
     *
     * This seeder runs automatically when a new tenant is created.
     * It sets up:
     * - Permissions (view-customer, create-payment, etc.)
     * - Roles (admin, area manager, data entry person, etc.)
     * - Communication templates
     * - Default admin user for the tenant
     */
    public function run(): void
    {
        $this->ensureTenantContext();

        // Seed permissions (view-customer, create-payment, etc.)
        $this->call(PermissionSeeder::class);

        // Seed roles (admin, area manager, etc.) with their permissions
        $this->call(RoleSeeder::class);

        // Seed communication templates (SMS, Email, WhatsApp templates)
        $this->call(CommunicationTemplateSeeder::class);

        // Get the tenant's email from central database
        $databaseName = DB::connection()->getDatabaseName();
        $tenantId = str_replace('tenant', '', $databaseName);

        // Get tenant email from central database
        $tenantEmail = 'test@mail.com'; // Default fallback
        try {
            $tenant = DB::connection('central')
                ->table('tenants')
                ->where('id', $tenantId)
                ->first();

            if ($tenant && !empty($tenant->email)) {
                $tenantEmail = $tenant->email;
            }
        } catch (\Exception $e) {
            // If we can't get tenant email, use default
            $this->command->warn('Could not retrieve tenant email from central database, using default: ' . $tenantEmail);
        }

        // Extract username from email (everything before @ sign)
        // Example: "company@example.com" -> "company"
        $username = explode('@', $tenantEmail)[0] ?? 'testuser';

        // Create default admin user for the tenant
        // Use the tenant's email from central database
        // Username (login_id) is extracted from email (part before @)
        $user = User::updateOrCreate(
            [
                'email' => $tenantEmail,
            ],
            [
                'name' => 'Test User',
                'login_id' => $username,
                'password' => Hash::make("$username@1234"),
                'nic' => '123456789012',
                'phone' => '123456789012',
                'current_role' => 'admin',
                'status' => 'active',
            ]
        );

        // Assign admin role to the default user
        $user->syncRoles(['admin']);
    }

    protected function ensureTenantContext(): void
    {
        $db = DB::connection()->getDatabaseName();
        if (DB::getDefaultConnection() === 'central' || !str_starts_with($db, 'tenant')) {
            throw new \Exception("DatabaseSeeder should ONLY run on tenant databases. Current: {$db}");
        }
    }
}
