<?php

namespace App\Http\Requests\Complaint;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use App\Models\Employee;

class ComplaintRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Check if this is an update (PUT/PATCH) or create (POST)
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH']);

        return [
            'customer_id' => [$isUpdate ? 'nullable' : 'required', 'exists:customers,id'],
            'assigned_to' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    // Skip validation if value is null, empty string, or 0
                    if (empty($value) || $value === '0' || $value === 0) {
                        return;
                    }

                    // Convert to integer and check if employee exists
                    $employeeId = is_numeric($value) ? (int) $value : $value;
                    if ($employeeId && !Employee::where('id', $employeeId)->whereNull('deleted_at')->exists()) {
                        $fail('Selected employee does not exist.');
                    }
                },
            ],
            'subject' => [$isUpdate ? 'nullable' : 'required', 'string', 'max:255'],
            'description' => [$isUpdate ? 'nullable' : 'required', 'string'],
            'priority' => [$isUpdate ? 'nullable' : 'required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'category' => [$isUpdate ? 'nullable' : 'required', Rule::in(['Technical', 'Billing', 'Service', 'Network'])],
            'status' => ['nullable', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'resolution' => ['nullable', 'string'],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Customer is required.',
            'customer_id.exists' => 'Selected customer does not exist.',
            'assigned_to.exists' => 'Selected employee does not exist.',
            'subject.required' => 'Subject is required.',
            'subject.max' => 'Subject must not exceed 255 characters.',
            'description.required' => 'Description is required.',
            'priority.required' => 'Priority is required.',
            'priority.in' => 'Priority must be one of: low, medium, high, critical.',
            'category.required' => 'Category is required.',
            'category.in' => 'Category must be one of: Technical, Billing, Service, Network.',
            'status.in' => 'Status must be one of: open, in_progress, resolved, closed.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422));
    }
}

