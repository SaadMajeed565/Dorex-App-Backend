<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'employee_id' => [
                'required',
                'exists:employees,id',
                Rule::unique('accounts', 'employee_id')->whereNull('deleted_at'),
            ],
            'account_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('accounts', 'account_number')->whereNull('deleted_at'),
            ],
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,suspended,closed',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => 'Please select an employee.',
            'employee_id.exists' => 'The selected employee does not exist.',
            'employee_id.unique' => 'This employee already has an account.',
            'account_number.unique' => 'This account number is already in use.',
        ];
    }
}

