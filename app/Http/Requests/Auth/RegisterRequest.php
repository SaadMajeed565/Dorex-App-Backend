<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Try to detect the currently edited model (customer or employee)
        $customerParam = $this->route('customer');
        $employeeParam = $this->route('employee');

        $userId = null;

        // If the route has a customer parameter
        if (!is_null($customerParam)) {
            if (is_object($customerParam)) {
                // When route model binding is used
                $userId = $customerParam->user_id ?? $customerParam->id ?? null;
            } else {
                // When only the ID is passed (no route model binding)
                $userId = \App\Models\Customer::whereKey($customerParam)->value('user_id');
            }
        }

        // If the route has an employee parameter (and no customer)
        if (is_null($userId) && !is_null($employeeParam)) {
            if (is_object($employeeParam)) {
                // When route model binding is used
                $userId = $employeeParam->user_id ?? $employeeParam->id ?? null;
            } else {
                // When only the ID is passed (no route model binding)
                $userId = \App\Models\Employee::whereKey($employeeParam)->value('user_id');
            }
        }

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'login_id' => ['nullable', 'string', Rule::unique('users', 'login_id')->ignore($userId)],
            'password' => $userId
                ? ['nullable', 'confirmed', Rules\Password::defaults()] // update
                : ['required', 'confirmed', Rules\Password::defaults()],  // create
            'nic' => ['sometimes', 'string', Rule::unique('users', 'nic')->ignore($userId)],
            'phone' => ['sometimes', 'string', 'max:20'],
            'alternative_phone' => ['nullable', 'string', 'max:20'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            // Area: existing ID (numeric string) or new area name (create on first use)
            'area' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            // User status: active | inactive | suspended
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'suspended'])],
            // Role: for central registration (company-admin, super-admin)
            'role' => ['sometimes', 'string', Rule::in(['super-admin', 'company-admin'])],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422));
    }
}
