<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Auth\RegisterRequest as UserRegisterRequest;

class UpdateRequest extends UserRegisterRequest
{
    public function authorize(): bool
    {
        // Allow customer registration (true means anyone can register)
        return true;
    }


    public function rules(): array
    {
        // Merge common rules from parent and add customer-specific fields
        return array_merge(parent::rules(), [
            'fee_amount'      => ['nullable', 'numeric', 'min:0'],
            'payment_date'    => ['nullable', 'date'],
            'panel_id'        => ['nullable', 'string', 'max:255'],
            'panel_password'  => ['nullable', 'string', 'max:255'],
        ]);
    }
}
