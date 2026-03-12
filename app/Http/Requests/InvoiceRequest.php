<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvoiceRequest extends FormRequest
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
        $rules = [
            'customer_id' => 'required|exists:customers,id',
            'subscription_id' => 'nullable|exists:subscriptions,id',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_type' => 'nullable|in:percentage,fixed',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'notes' => 'nullable|string|max:1000',
            'terms' => 'nullable|string|max:2000',
            'currency' => 'nullable|string|max:10',
            'status' => 'nullable|in:unpaid,partial,paid,overdue,cancelled',
            'delivery_status' => 'nullable|in:draft,sent,failed',
        ];

        // For updates, make certain fields optional
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['customer_id'] = 'sometimes|exists:customers,id';
            $rules['items'] = 'sometimes|array|min:1';
            $rules['issue_date'] = 'sometimes|date';
            $rules['due_date'] = 'sometimes|date|after_or_equal:issue_date';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Please select a customer.',
            'customer_id.exists' => 'The selected customer does not exist.',
            'items.required' => 'At least one invoice item is required.',
            'items.min' => 'At least one invoice item is required.',
            'items.*.description.required' => 'Each item must have a description.',
            'items.*.quantity.required' => 'Each item must have a quantity.',
            'items.*.quantity.min' => 'Quantity must be at least 0.01.',
            'items.*.unit_price.required' => 'Each item must have a unit price.',
            'items.*.unit_price.min' => 'Unit price cannot be negative.',
            'due_date.after_or_equal' => 'Due date must be on or after the issue date.',
            'tax_rate.max' => 'Tax rate cannot exceed 100%.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Calculate item totals
        if ($this->has('items') && is_array($this->items)) {
            $items = collect($this->items)->map(function ($item) {
                $item['total'] = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                return $item;
            })->toArray();

            $this->merge(['items' => $items]);
        }
    }
}

