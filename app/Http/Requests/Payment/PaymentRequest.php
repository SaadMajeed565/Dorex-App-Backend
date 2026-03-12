<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow all authenticated users for now — adjust if you have role checks later
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => 'required|exists:customers,id',
            'employee_id' => 'nullable|exists:employees,id',
            'account_id' => 'nullable|exists:accounts,id',
            'invoice_id' => 'required|exists:invoices,id',

            'amount' => 'required|numeric|min:0',
            'balance_after' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'late_fee' => 'nullable|numeric|min:0',

            // 'payment_mode_id' => 'nullable|exists:payment_modes,id', // if you re-enable it later

            'slip_no' => 'nullable|string|max:255',
            'pay_date' => 'nullable|date',
            'status' => 'required|in:paid,refunded',
        ];
    }

    /**
     * Custom validation messages (optional but cleaner UX).
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Customer is required.',
            'customer_id.exists' => 'Selected customer does not exist.',
            'employee_id.exists' => 'Selected employee does not exist.',
            'account_id.exists' => 'Selected account does not exist.',
            'invoice_id.required' => 'Please select an invoice. Every payment applies to an invoice.',
            'invoice_id.exists' => 'Selected invoice does not exist.',
            'subscription_id.exists' => 'Selected subscription does not exist.',

            'amount.required' => 'Payment amount is required.',
            'amount.numeric' => 'Payment amount must be a valid number.',
            'pay_date.required' => 'Payment date is required.',
        ];
    }
}
