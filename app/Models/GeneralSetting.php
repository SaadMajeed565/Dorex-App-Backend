<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Retrieve a setting value by key.
     */
    public static function getValue(string $key, $default = null)
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    /**
     * Upsert a setting value by key.
     */
    public static function setValue(string $key, $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Retrieve multiple settings and return keyed array.
     *
     * @param array<int, string> $keys
     */
    public static function getValues(array $keys): array
    {
        return static::query()
            ->whereIn('key', $keys)
            ->get()
            ->pluck('value', 'key')
            ->toArray();
    }
}

