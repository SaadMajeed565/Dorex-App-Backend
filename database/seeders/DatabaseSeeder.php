<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call(PermissionSeeder::class);
        $this->call(RoleSeeder::class);
        $this->call(CommunicationTemplateSeeder::class);

        $user = User::updateOrCreate(
            [
                'email' => 'test@mail.com',
            ],
            [
                'name' => 'Test User',
                'login_id' => 'testuser',
                'password' => Hash::make('test@1234'),
                'nic' => '123456789012',
                'phone' => '123456789012',
                'current_role' => 'admin',
            ]
        );

        $user->syncRoles(['admin']);
    }
}
