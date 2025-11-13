<?php

namespace App\Http\Requests\CommunicationTemplate;

use App\Models\CommunicationTemplate;
use App\Support\CommunicationTemplateTokens;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'channel' => ['sometimes', 'string'],
            'provider_template_name' => ['nullable', 'string', 'max:255'],
            'template_language' => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'variables' => ['nullable', 'array'],
            'variables.*.name' => ['required_with:variables', 'string'],
            'variables.*.label' => ['nullable', 'string', 'max:255'],
            'variables.*.required' => ['nullable', 'boolean'],
            'variables.*.default' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var CommunicationTemplate|null $template */
            $template = $this->route('communication_template');
            $channel = $this->input('channel', $template?->channel);

            if (!$channel || !CommunicationTemplateTokens::isChannelSupported($channel)) {
                $validator->errors()->add('channel', 'Unsupported communication channel.');
                return;
            }

            if ($channel === 'WhatsApp') {
                $providerName = $this->input('provider_template_name', $template?->provider_template_name);
                if (empty($providerName)) {
                    $validator->errors()->add('provider_template_name', 'Provider template name is required for WhatsApp templates.');
                }

                $language = $this->input('template_language', $template?->template_language);
                if (empty($language)) {
                    $validator->errors()->add('template_language', 'Template language is required for WhatsApp templates.');
                }
            }

            $variables = $this->input('variables', $template?->variables ?? []);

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
    public function validatedPayload(CommunicationTemplate $template): array
    {
        $validated = $this->validated();

        $channel = $validated['channel'] ?? $template->channel;

        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = (bool) $validated['is_active'];
        }

        if (array_key_exists('template_language', $validated)) {
            $validated['template_language'] = $validated['template_language']
                ? trim((string) $validated['template_language'])
                : null;
        }

        if (array_key_exists('variables', $validated)) {
            $validated['variables'] = CommunicationTemplateTokens::mapVariables(
                $channel,
                $validated['variables'] ?? []
            );
        }

        return $validated;
    }
}

