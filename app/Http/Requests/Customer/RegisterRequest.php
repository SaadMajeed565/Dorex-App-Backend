<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Auth\RegisterRequest as UserRegisterRequest;

class RegisterRequest extends UserRegisterRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow customer registration (true means anyone can register)
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Merge common rules from parent and add customer-specific fields
        return array_merge(parent::rules(), [
            'fee_amount'      => ['sometimes', 'numeric', 'min:0'],
            'payment_date'    => ['sometimes', 'date'],
            'panel_id'        => ['sometimes', 'string', 'max:255'],
            'panel_password'  => ['sometimes', 'string', 'max:255'],
        ]);
    }
}
