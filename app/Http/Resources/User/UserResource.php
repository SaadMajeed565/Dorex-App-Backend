<?php

namespace App\Http\Resources\User;

use App\Http\Resources\BaseResource;
use App\Models\User;

class UserResource extends BaseResource
{
    public function toArray($request): array
    {
        // Ensure roles and permissions are loaded
        if (!$this->relationLoaded('roles')) {
            $this->load('roles.permissions');
        }
        if (!$this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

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
            'profile_photo' => $this->profile_photo ? asset('storage/'.$this->profile_photo) : null,
            'area' => $this->area_name ?? $this->area, // Return area name if available, otherwise ID
            'area_id' => $this->area, // Keep area_id for reference
            'address' => $this->address,
            'status' => $this->status,
            'role' => $this->current_role,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()->all()),
            // This includes both direct permissions AND permissions from roles, excluding tenant management permissions
            'permissions' => $tenantPermissions->pluck('name')->values()->all(),
        ];
    }
}

