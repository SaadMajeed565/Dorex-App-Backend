<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class InventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Get the inventory ID from route parameter (for updates, ignore unique on same record)
        $inventoryId = $this->route('inventory'); // This is the ID (string/int), not an object

        return [
            'name'       => ['required', 'string', 'max:255'],
            'sku'        => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('inventory', 'sku')->ignore($inventoryId),
            ],
            'barcode'    => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('inventory', 'barcode')->ignore($inventoryId),
            ],
            'category'   => ['required', 'string', 'max:100'],
            'location'   => ['nullable', 'string', 'max:255'],
            'quantity'   => ['required', 'integer', 'min:0'],
            'min_stock'  => ['nullable', 'integer', 'min:0'],
            'max_stock'  => ['nullable', 'integer', 'min:0', 'gt:min_stock'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'status'     => ['nullable', 'in:In Stock,Low Stock,Out of Stock'],
            'supplier'   => ['nullable', 'string', 'max:255'],
            'notes'      => ['nullable', 'string'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status'  => false,
            'message' => 'Validation failed',
            'errors'  => $validator->errors(),
        ], 422));
    }
}







