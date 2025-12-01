<?php

namespace App\Http\Resources\User;

use App\Http\Resources\BaseResource;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class ProfileResource extends BaseResource
{
    public function toArray($request): array
    {
        // Filter out tenant management permissions - tenant users should never have these
        $allPermissions = $this->getAllPermissions();
        $tenantPermissions = User::excludeTenantPermissions($allPermissions);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'login_id' => $this->login_id,
            'nic' => $this->nic,
            'phone' => $this->phone,
            'alternative_phone' => $this->alternative_phone,
            'profile_photo' => $this->profile_photo ? '/profile/photo' : null,
            'area' => $this->area_name ?? $this->area, // Return area name if available, otherwise ID
            'area_id' => $this->area, // Keep area_id for reference
            'address' => $this->address,
            'status' => $this->status,
            'active' => $this->status === 'active',
            'role' => $this->current_role,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()->all()),
            'permissions' => $tenantPermissions->pluck('name')->values()->all(),
            'all_permissions' => $tenantPermissions->pluck('name')->values()->all(),

            // Authentication & Security
            'email_verified_at' => $this->email_verified_at?->format('Y-m-d H:i:s'),
            'last_login_at' => $this->last_login_at?->format('Y-m-d H:i:s'),
            'last_login_ip' => $this->last_login_ip,
            'two_factor_enabled' => $this->two_factor_enabled,

            // Employee relationship
            'employee' => $this->whenLoaded('employee', function () {
                return [
                    'id' => $this->employee->id,
                    'designation' => $this->employee->designation,
                ];
            }),

            // Customer relationship
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'fee_amount' => $this->customer->fee_amount,
                    'payment_date' => $this->customer->payment_date?->format('Y-m-d'),
                    'panel_id' => $this->customer->panel_id,
                    'panel_password' => $this->customer->panel_password,
                ];
            }),

            // Timestamps
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}

