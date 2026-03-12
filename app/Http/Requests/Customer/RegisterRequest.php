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
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Parse inventory_items JSON string to array if it exists
        if ($this->has('inventory_items') && is_string($this->inventory_items)) {
            $decoded = json_decode($this->inventory_items, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->merge([
                    'inventory_items' => $decoded,
                ]);
            } else {
                // If JSON decode fails, set to empty array
                $this->merge([
                    'inventory_items' => [],
                ]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get customer ID for unique validation (if updating)
        $customerId = null;
        if ($this->route('customer')) {
            $customerParam = $this->route('customer');
            if (is_object($customerParam)) {
                $customerId = $customerParam->id ?? null;
            } else {
                $customerId = $customerParam;
            }
        }

        // Merge common rules from parent and add customer-specific fields
        return array_merge(parent::rules(), [
            'username'        => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('customers', 'username')->ignore($customerId)],
            'fee_amount'      => ['sometimes', 'numeric', 'min:0'],
            'payment_date'    => ['sometimes', 'date'],
            'panel_id'        => ['sometimes', 'string', 'max:255'],
            'panel_password'  => ['sometimes', 'string', 'max:255'],
            'package_id'      => ['sometimes', 'nullable', 'exists:packages,id'],
            'inventory_items' => ['sometimes', 'array'],
            'inventory_items.*.inventory_id' => ['required_with:inventory_items', 'exists:inventory,id'],
            'inventory_items.*.quantity' => ['required_with:inventory_items', 'integer', 'min:1'],
            'inventory_items.*.unit_price' => ['required_with:inventory_items', 'numeric', 'min:0'],
        ]);
    }
}
