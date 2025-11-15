<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * CommunicationSetting Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class CommunicationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel',
        'key',
        'value',
    ];

    /**
     * Get a setting value by channel and key
     */
    public static function getValue(string $channel, string $key, $default = null)
    {
        $setting = self::where('channel', $channel)
            ->where('key', $key)
            ->first();
        
        return $setting ? $setting->value : $default;
    }

    /**
     * Set a setting value by channel and key
     */
    public static function setValue(string $channel, string $key, $value): self
    {
        return self::updateOrCreate(
            [
                'channel' => $channel,
                'key' => $key,
            ],
            [
                'value' => $value,
            ]
        );
    }

    /**
     * Get all settings for a channel
     */
    public static function getChannelSettings(string $channel): array
    {
        $settings = self::where('channel', $channel)->get();
        $result = [];
        
        foreach ($settings as $setting) {
            $result[$setting->key] = $setting->value;
        }
        
        return $result;
    }

    /**
     * Save multiple settings for a channel
     */
    public static function saveChannelSettings(string $channel, array $settings): void
    {
        foreach ($settings as $key => $value) {
            self::setValue($channel, $key, $value);
        }
    }
}

