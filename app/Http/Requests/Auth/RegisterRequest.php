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
        // Get the route parameter, whether it's 'customer' or 'employee'
        $userModel = $this->route('customer') ?? $this->route('employee');
        // Get the user ID to ignore in unique validation
        $userId = $userModel?->user_id ?? $userModel?->id ?? null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required_without:login_id', 'nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'login_id' => ['required_without:email', 'nullable', 'string', Rule::unique('users', 'login_id')->ignore($userId)],
            'password' => $userId
                ? ['nullable', 'confirmed', Rules\Password::defaults()] // update
                : ['required', 'confirmed', Rules\Password::defaults()],  // create
            'nic' => ['required', 'string', Rule::unique('users', 'nic')->ignore($userId)],
            'phone' => ['required', 'string', 'max:20'],
            'alternative_phone' => ['nullable', 'string', 'max:20'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'area' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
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
