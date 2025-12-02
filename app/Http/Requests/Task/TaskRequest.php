<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use App\Models\Employee;

class TaskRequest extends FormRequest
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
        return [
            'assigned_to' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    // Allow null or empty string
                    if (empty($value)) {
                        return;
                    }
                    // Ensure it's an integer
                    $employeeId = (int) $value;
                    if ($employeeId <= 0) {
                        $fail('Selected employee does not exist.');
                        return;
                    }
                    // Check if employee exists and is not soft-deleted
                    if (!Employee::where('id', $employeeId)->whereNull('deleted_at')->exists()) {
                        $fail('Selected employee does not exist.');
                    }
                },
            ],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'subscription_id' => ['nullable', 'exists:subscriptions,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'status' => ['nullable', Rule::in(['pending', 'in_progress', 'completed', 'cancelled'])],
            'type' => ['required', Rule::in(['installation', 'maintenance', 'repair', 'upgrade', 'other'])],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Task title is required.',
            'title.max' => 'Task title must not exceed 255 characters.',
            'assigned_to.exists' => 'Selected employee does not exist.',
            'customer_id.exists' => 'Selected customer does not exist.',
            'subscription_id.exists' => 'Selected subscription does not exist.',
            'priority.required' => 'Priority is required.',
            'priority.in' => 'Priority must be one of: low, medium, high, critical.',
            'status.in' => 'Status must be one of: pending, in_progress, completed, cancelled.',
            'type.required' => 'Task type is required.',
            'type.in' => 'Task type must be one of: installation, maintenance, repair, upgrade, other.',
            'due_date.date' => 'Due date must be a valid date.',
            'due_date.after_or_equal' => 'Due date must be today or a future date.',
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
