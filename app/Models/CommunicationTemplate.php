<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * CommunicationTemplate Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class CommunicationTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel',
        'name',
        'provider_template_name',
        'template_language',
        'subject',
        'body',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Render subject using provided variables.
     */
    public function renderSubject(array $variables = []): ?string
    {
        return $this->subject ? $this->renderContent($this->subject, $variables) : null;
    }

    /**
     * Render body using provided variables.
     */
    public function renderBody(array $variables = []): ?string
    {
        return $this->body ? $this->renderContent($this->body, $variables) : null;
    }

    /**
     * Get variables in defined order.
     */
    public function variableList(): array
    {
        $variables = $this->variables ?? [];

        if (array_is_list($variables)) {
            return $variables;
        }

        // Ensure consistent structure
        return collect($variables)
            ->map(function ($value, $key) {
                if (is_array($value)) {
                    return array_merge([
                        'name' => $value['name'] ?? (is_string($key) ? $key : null),
                        'label' => $value['label'] ?? ucfirst(str_replace('_', ' ', $key)),
                        'required' => $value['required'] ?? true,
                    ], $value);
                }

                return [
                    'name' => is_string($value) ? $value : (is_string($key) ? $key : (string) $key),
                    'label' => ucfirst(str_replace('_', ' ', is_string($value) ? $value : $key)),
                    'required' => true,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Map variables into ordered list of values for providers like WhatsApp.
     */
    public function mapVariablesForProvider(array $values): array
    {
        return collect($this->variableList())->map(function ($definition) use ($values) {
            $name = $definition['name'] ?? null;

            if (!$name) {
                return null;
            }

            return $values[$name] ?? $definition['default'] ?? '';
        })->filter(fn ($value) => !is_null($value))->values()->all();
    }

    /**
     * Render content by replacing placeholders with provided values.
     */
    protected function renderContent(string $content, array $variables = []): string
    {
        return preg_replace_callback('/{{\s*(.*?)\s*}}/', function ($matches) use ($variables) {
            $key = $matches[1] ?? '';

            if (array_key_exists($key, $variables)) {
                return (string) $variables[$key];
            }

            // Support dot notation
            $segments = explode('.', $key);
            $value = $variables;
            foreach ($segments as $segment) {
                if (is_array($value) && array_key_exists($segment, $value)) {
                    $value = $value[$segment];
                } else {
                    $value = null;
                    break;
                }
            }

            return $value !== null ? (string) $value : '';
        }, $content);
    }
}

