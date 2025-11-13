<?php

namespace App\Http\Requests\Communication;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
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
            'type' => ['sometimes', 'string', 'in:Email,WhatsApp,SMS,Push Notification,Phone Call'],
            'recipient_type' => ['sometimes', 'string', 'in:customers,employees,both'],
            'subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'message' => ['sometimes', 'nullable', 'string'],
            'template_id' => ['sometimes', 'nullable', 'exists:communication_templates,id'],
            'template_variables' => ['sometimes', 'array'],
            'template_variables.*' => ['nullable'],
            'send_immediately' => ['sometimes', 'boolean'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
            'status' => ['sometimes', 'string', 'in:Draft,Scheduled,Sent,Failed'],
            'customer_ids' => ['sometimes', 'array'],
            'customer_ids.*' => ['exists:customers,id'],
            'employee_ids' => ['sometimes', 'array'],
            'employee_ids.*' => ['exists:employees,id'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('send_immediately')) {
            $this->merge([
                'send_immediately' => filter_var($this->send_immediately, FILTER_VALIDATE_BOOLEAN),
            ]);
        }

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
            $communication = $this->route('communication');
            $type = $this->input('type', $communication?->type);
            $templateId = $this->input('template_id', $communication?->template_id);

            if (in_array($type, ['WhatsApp', 'Email'], true) && empty($templateId)) {
                $validator->errors()->add('template_id', 'A template is required for ' . $type . ' communications.');
            }
        });
    }
}
