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
        $allPermissions = $this->getTenantPermissions($guard);

        // Admin - All tenant permissions
        Role::firstOrCreate(['name' => 'admin'], ['guard_name' => $guard])
            ->syncPermissions($allPermissions);

        // Area Manager - View all + update/create specific
        Role::firstOrCreate(['name' => 'area manager'], ['guard_name' => $guard])
            ->syncPermissions($this->getTenantPermissions($guard)->filter(fn($p) =>
                str_starts_with($p->name, 'view-') ||
                in_array($p->name, ['update-area', 'update-customer', 'update-subscription',
                                   'update-payment', 'update-complaint', 'create-complaint', 'create-payment'])
            ));

        // Data Entry - View, create, update (no delete)
        Role::firstOrCreate(['name' => 'data entry person'], ['guard_name' => $guard])
            ->syncPermissions($this->getTenantPermissions($guard)->filter(fn($p) =>
                str_starts_with($p->name, 'view-') ||
                str_starts_with($p->name, 'create-') ||
                str_starts_with($p->name, 'update-')
            ));

        // Ground Worker - Limited view only
        Role::firstOrCreate(['name' => 'ground worker'], ['guard_name' => $guard])
            ->syncPermissions(Permission::where('guard_name', $guard)
                ->whereIn('name', ['view-equipment', 'view-area', 'view-customer',
                                  'view-subscription', 'view-payment', 'view-complaint'])
                ->get());

        $this->clearCache();
    }

    protected function getTenantPermissions(string $guard)
    {
        return Permission::where('guard_name', $guard)
            ->whereNotIn('name', ['view-tenant', 'create-tenant', 'update-tenant', 'delete-tenant', 'manage-tenants'])
            ->where('name', 'not like', '%tenant%')
            ->get();
    }

    protected function clearCache(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        User::all()->each(fn($u) => $u->load('roles.permissions'));
    }
}
