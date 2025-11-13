<?php

namespace App\Http\Requests\Employee;

use App\Http\Requests\Auth\RegisterRequest as UserRegisterRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends UserRegisterRequest
{
    public function rules(): array
    {
        // Inherit all user rules
        $rules = parent::rules();

        // Add extra rule for employee-specific field
        $rules['designation'] = [
            'required',
            'string',
            'max:255',
            Rule::exists('roles', 'name')->where('guard_name', 'api'),
        ];

        return $rules;
    }
}
