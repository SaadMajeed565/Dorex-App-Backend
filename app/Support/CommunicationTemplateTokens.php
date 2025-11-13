<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CommunicationTemplateTokens
{
    /**
     * Get all defined tokens.
     */
    public static function all(): Collection
    {
        return collect(config('communication_tokens', []));
    }

    /**
     * Get supported channels.
     */
    public static function channels(): array
    {
        return static::all()
            ->flatMap(fn ($token) => Arr::wrap($token['channels'] ?? []))
            ->unique()
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Determine if channel is supported.
     */
    public static function isChannelSupported(?string $channel): bool
    {
        if (!$channel) {
            return false;
        }

        return in_array($channel, static::channels(), true);
    }

    /**
     * Get tokens grouped by channel.
     */
    public static function grouped(): array
    {
        $channels = static::channels();

        $grouped = [];
        foreach ($channels as $channel) {
            $grouped[$channel] = static::forChannel($channel);
        }

        return $grouped;
    }

    /**
     * Find tokens available for a specific channel.
     */
    public static function forChannel(string $channel): array
    {
        return static::all()
            ->filter(fn ($token) => in_array($channel, Arr::wrap($token['channels'] ?? []), true))
            ->map(fn ($token) => [
                'name' => $token['name'],
                'label' => $token['label'] ?? $token['name'],
                'source' => $token['source'] ?? null,
                'description' => $token['description'] ?? null,
                'required_by_default' => $token['required'] ?? false,
                'default' => $token['default'] ?? null,
            ])
            ->values()
            ->toArray();
    }

    /**
     * Locate a specific token by channel and name.
     */
    public static function find(string $channel, string $name): ?array
    {
        if (!$name) {
            return null;
        }

        return collect(static::forChannel($channel))
            ->firstWhere('name', $name);
    }

    /**
     * Prepare variables payload for storage.
     *
     * @throws ValidationException
     */
    public static function mapVariables(string $channel, array $variables): array
    {
        if (empty($variables)) {
            return [];
        }

        $mapped = [];

        foreach ($variables as $index => $variable) {
            $name = $variable['name'] ?? null;

            if (!$name) {
                throw ValidationException::withMessages([
                    "variables.$index.name" => 'Variable name is required.',
                ]);
            }

            $tokenDefinition = static::find($channel, $name);

            if (!$tokenDefinition) {
                throw ValidationException::withMessages([
                    "variables.$index.name" => 'This variable is not available for the selected channel.',
                ]);
            }

            $mapped[] = [
                'name' => $tokenDefinition['name'],
                'label' => $variable['label'] ?? $tokenDefinition['label'],
                'source' => $tokenDefinition['source'],
                'required' => array_key_exists('required', $variable)
                    ? (bool) $variable['required']
                    : (bool) $tokenDefinition['required_by_default'],
                'default' => static::normalizeDefaultValue($variable['default'] ?? $tokenDefinition['default']),
            ];
        }

        return $mapped;
    }

    /**
     * Normalise default values to null when empty.
     */
    protected static function normalizeDefaultValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = is_string($value) ? trim($value) : $value;

        if ($value === '' || $value === []) {
            return null;
        }

        return (string) $value;
    }
}

