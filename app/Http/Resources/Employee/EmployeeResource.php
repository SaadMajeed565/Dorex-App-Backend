<?php

namespace App\Http\Resources\Employee;

use App\Http\Resources\BaseResource;
use App\Http\Resources\User\UserResource;

class EmployeeResource extends BaseResource
{
    public function toArray($request): array
    {
        // Use the related user for parent fields
        $data = (new UserResource($this->user))->toArray($request) ?? [];
        $rolesCollection = $this->user?->roles;
        $roleNames = $rolesCollection ? $rolesCollection->pluck('name')->values()->all() : [];
        $designation = $this->designation ?? ($roleNames[0] ?? null);

        // Add employee-specific fields
        $data['employee'] = [
            'id'          => $this->id,
            'designation' => $designation,
        ];

        $data['designation'] = $designation;
        $data['roles'] = $roleNames;

        return $data;
    }
}

