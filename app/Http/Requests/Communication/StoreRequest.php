<?php

namespace App\Http\Requests\Communication;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Adjust based on your authorization logic
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:Email,WhatsApp,SMS,Push Notification,Phone Call'],
            'recipient_type' => ['required', 'string', 'in:customers,employees,both'],
            'subject' => ['required_without:template_id', 'nullable', 'string', 'max:255'],
            'message' => ['required_without:template_id', 'nullable', 'string'],
            'template_id' => ['nullable', 'exists:communication_templates,id'],
            'template_variables' => ['nullable', 'array'],
            'template_variables.*' => ['nullable'],
            'send_immediately' => ['sometimes', 'boolean'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
            'customer_ids' => ['required_if:recipient_type,customers', 'required_if:recipient_type,both', 'array'],
            'customer_ids.*' => ['exists:customers,id'],
            'employee_ids' => ['required_if:recipient_type,employees', 'required_if:recipient_type,both', 'array'],
            'employee_ids.*' => ['exists:employees,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Communication type is required.',
            'type.in' => 'Invalid communication type.',
            'recipient_type.required' => 'Recipient type is required.',
            'recipient_type.in' => 'Invalid recipient type.',
            'subject.required_without' => 'Subject is required when no template is selected.',
            'message.required_without' => 'Message is required when no template is selected.',
            'template_id.exists' => 'Selected template is invalid.',
            'customer_ids.required_if' => 'Please select at least one customer.',
            'employee_ids.required_if' => 'Please select at least one employee.',
            'scheduled_at.after' => 'Scheduled date must be in the future.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert string boolean to actual boolean
        if ($this->has('send_immediately')) {
            $this->merge([
                'send_immediately' => filter_var($this->send_immediately, FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        // Ensure customer_ids and employee_ids are arrays
        if ($this->has('customer_ids') && !is_array($this->customer_ids)) {
            $this->merge([
                'customer_ids' => is_string($this->customer_ids) ? [$this->customer_ids] : [],
            ]);
        }

        if ($this->has('employee_ids') && !is_array($this->employee_ids)) {
            $this->merge([
                'employee_ids' => is_string($this->employee_ids) ? [$this->employee_ids] : [],
            ]);
        }
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $type = $this->input('type');
            $templateId = $this->input('template_id');

            if (in_array($type, ['WhatsApp', 'Email'], true) && empty($templateId)) {
                $validator->errors()->add('template_id', 'A template is required for ' . $type . ' communications.');
            }
        });
    }
}
