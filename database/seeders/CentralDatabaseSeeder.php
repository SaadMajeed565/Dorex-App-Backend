<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Central Database Seeder
 * 
 * This seeder is ONLY for CENTRAL database.
 * It seeds the central database with:
 * - Tenant management permissions
 * - Super admin user
 * 
 * Usage: php artisan db:seed --class=CentralDatabaseSeeder
 * Or: php artisan db:seed (if you set this as default)
 */
class CentralDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds for central database.
     */
    public function run(): void
    {
        // Seed super admin with tenant management permissions
        $this->call(SuperAdminSeeder::class);
    }
}

