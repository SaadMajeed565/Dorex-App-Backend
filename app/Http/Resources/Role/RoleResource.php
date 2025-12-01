<?php

namespace App\Http\Resources\Role;

use App\Http\Resources\BaseResource;
use App\Http\Resources\Permission\PermissionResource;
use App\Models\User;

class RoleResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        // Filter out tenant management permissions from role permissions
        $permissions = $this->whenLoaded('permissions');
        if ($permissions) {
            $permissions = User::excludeTenantPermissions(collect($permissions));
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'guard_name' => $this->guard_name,
            'description' => $this->description,

            // Permissions relationship - filtered to exclude tenant management permissions
            'permissions' => $permissions ? PermissionResource::collection($permissions) : null,

            // Timestamps
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

