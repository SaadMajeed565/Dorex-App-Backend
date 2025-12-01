<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
        $accountId = $this->route('account');

        return [
            'account_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('accounts', 'account_number')->ignore($accountId)->whereNull('deleted_at'),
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
            'account_number.unique' => 'This account number is already in use.',
        ];
    }
}

