<?php

namespace App\Http\Requests\CommunicationTemplate;

use App\Support\CommunicationTemplateTokens;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'string'],
            'provider_template_name' => ['nullable', 'string', 'max:255'],
            'template_language' => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'variables' => ['nullable', 'array'],
            'variables.*.name' => ['required', 'string'],
            'variables.*.label' => ['nullable', 'string', 'max:255'],
            'variables.*.required' => ['nullable', 'boolean'],
            'variables.*.default' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $channel = $this->input('channel');

            if (!CommunicationTemplateTokens::isChannelSupported($channel)) {
                $validator->errors()->add('channel', 'Unsupported communication channel.');
                return;
            }

            if ($channel === 'WhatsApp' && empty($this->input('provider_template_name'))) {
                $validator->errors()->add('provider_template_name', 'Provider template name is required for WhatsApp templates.');
            }

            if ($channel === 'WhatsApp' && empty($this->input('template_language'))) {
                $validator->errors()->add('template_language', 'Template language is required for WhatsApp templates.');
            }

            $variables = $this->input('variables', []);

            foreach ($variables as $index => $variable) {
                $name = $variable['name'] ?? null;
                if (!$name) {
                    continue;
                }

                if (!CommunicationTemplateTokens::find($channel, $name)) {
                    $validator->errors()->add("variables.$index.name", 'Invalid variable selected for this channel.');
                }
            }
        });
    }

    /**
     * Prepare validated payload for storage.
     *
     * @throws ValidationException
     */
    public function validatedPayload(): array
    {
        $validated = $this->validated();

        $validated['is_active'] = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : true;

        if (!empty($validated['template_language'])) {
            $validated['template_language'] = trim($validated['template_language']);
        } else {
            $validated['template_language'] = null;
        }

        $validated['variables'] = CommunicationTemplateTokens::mapVariables(
            $validated['channel'],
            $validated['variables'] ?? []
        );

        return $validated;
    }
}

