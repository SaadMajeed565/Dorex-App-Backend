<?php

namespace App\Http\Requests\Employee;

use Illuminate\Validation\Rule;
use App\Http\Requests\Auth\RegisterRequest as UserRegisterRequest;
use App\Models\Employee;

class UpdateRequest extends UserRegisterRequest
{
    public function rules(): array
    {
        $employeeId = $this->route('employee'); // Get employee ID from route
        $employee = Employee::find($employeeId);
        $userId = $employee?->user_id ?? null; // Get related user ID
        $rules = parent::rules();

        // Base user rules (modify them for update)
        $rules = [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'login_id' => [
                'sometimes',
                'nullable',
                'string',
                Rule::unique('users', 'login_id')->ignore($userId),
            ],
            'password' => ['nullable', 'confirmed'],
            'nic' => [
                'sometimes',
                'string',
                Rule::unique('users', 'nic')->ignore($userId),
            ],
            'phone' => ['sometimes', 'string', 'max:20'],

            // Employee specific
            'designation' => [
                'sometimes',
                'string',
                'max:255',
                Rule::exists('roles', 'name')->where('guard_name', 'api'),
            ],
        ];

        return $rules;
    }
}
