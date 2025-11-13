<?php

namespace App\Http\Controllers;

use App\Models\CommunicationSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommunicationSettingController extends Controller
{
    /**
     * Get all communication settings grouped by channel
     */
    public function index(): JsonResponse
    {
        $whatsappSettings = $this->formatSettings(CommunicationSetting::getChannelSettings('whatsapp'));
        $emailSettings = $this->formatSettings(CommunicationSetting::getChannelSettings('email'));
        $smsSettings = $this->formatSettings(CommunicationSetting::getChannelSettings('sms'));

        return response()->json([
            'status' => true,
            'data' => [
                'whatsapp' => $whatsappSettings,
                'email' => $emailSettings,
                'sms' => $smsSettings,
            ],
        ]);
    }

    /**
     * Get settings for a specific channel
     */
    public function show(string $channel): JsonResponse
    {
        $validChannels = ['whatsapp', 'email', 'sms'];
        
        if (!in_array($channel, $validChannels)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid channel. Must be one of: ' . implode(', ', $validChannels),
            ], 422);
        }

        $settings = $this->formatSettings(CommunicationSetting::getChannelSettings($channel));

        return response()->json([
            'status' => true,
            'data' => $settings,
        ]);
    }

    /**
     * Save settings for a specific channel
     */
    public function update(Request $request, string $channel): JsonResponse
    {
        $validChannels = ['whatsapp', 'email', 'sms'];
        
        if (!in_array($channel, $validChannels)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid channel. Must be one of: ' . implode(', ', $validChannels),
            ], 422);
        }

        // Validate based on channel
        $rules = $this->getValidationRules($channel);
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Prepare settings to save
        $settings = $request->all();
        
        // Convert boolean values to strings for storage
        foreach ($settings as $key => $value) {
            if (is_bool($value)) {
                $settings[$key] = $value ? '1' : '0';
            } elseif (is_null($value)) {
                $settings[$key] = '';
            } else {
                $settings[$key] = (string) $value;
            }
        }

        // Save settings
        CommunicationSetting::saveChannelSettings($channel, $settings);

        return response()->json([
            'status' => true,
            'message' => ucfirst($channel) . ' settings saved successfully',
            'data' => $this->formatSettings(CommunicationSetting::getChannelSettings($channel)),
        ]);
    }

    /**
     * Get validation rules for each channel
     */
    private function getValidationRules(string $channel): array
    {
        $rules = [];

        switch ($channel) {
            case 'whatsapp':
                $rules = [
                    'enabled' => 'sometimes|boolean',
                    'provider' => 'required_if:enabled,true|in:twilio,whatsapp_business,green_api',
                    'twilio_account_sid' => 'required_if:provider,twilio|nullable|string',
                    'twilio_auth_token' => 'required_if:provider,twilio|nullable|string',
                    'twilio_whatsapp_from' => 'required_if:provider,twilio|nullable|string',
                    'phone_number_id' => 'required_if:provider,whatsapp_business|nullable|string',
                    'access_token' => 'required_if:provider,whatsapp_business|nullable|string',
                    'webhook_verify_token' => 'nullable|string',
                    'green_api_instance_id' => 'required_if:provider,green_api|nullable|string',
                    'green_api_token' => 'required_if:provider,green_api|nullable|string',
                    'default_country_code' => 'nullable|string|max:5',
                ];
                break;

            case 'email':
                $rules = [
                    'enabled' => 'sometimes|boolean',
                    'driver' => 'required_if:enabled,true|in:smtp,mailgun,ses,postmark',
                    'host' => 'required_if:driver,smtp|nullable|string',
                    'port' => 'required_if:driver,smtp|nullable|integer|min:1|max:65535',
                    'encryption' => 'required_if:driver,smtp|nullable|in:tls,ssl',
                    'username' => 'required_if:driver,smtp|nullable|string',
                    'password' => 'required_if:driver,smtp|nullable|string',
                    'from_address' => 'required_if:enabled,true|nullable|email',
                    'from_name' => 'nullable|string|max:255',
                ];
                break;

            case 'sms':
                $rules = [
                    'enabled' => 'sometimes|boolean',
                    'provider' => 'required_if:enabled,true|nullable|string',
                    'api_key' => 'required_if:enabled,true|nullable|string',
                    'api_secret' => 'required_if:enabled,true|nullable|string',
                    'from_number' => 'required_if:enabled,true|nullable|string',
                ];
                break;
        }

        return $rules;
    }

    /**
     * Format settings with default values
     */
    private function formatSettings(array $settings): array
    {
        // Default values for WhatsApp
        $whatsappDefaults = [
            'enabled' => '0',
            'provider' => 'twilio',
            'twilio_account_sid' => '',
            'twilio_auth_token' => '',
            'twilio_whatsapp_from' => '',
            'phone_number_id' => '',
            'access_token' => '',
            'webhook_verify_token' => '',
            'green_api_instance_id' => '',
            'green_api_token' => '',
            'default_country_code' => '1',
        ];

        // Default values for Email
        $emailDefaults = [
            'enabled' => '1',
            'driver' => 'smtp',
            'host' => '',
            'port' => '587',
            'encryption' => 'tls',
            'username' => '',
            'password' => '',
            'from_address' => '',
            'from_name' => '',
        ];

        // Default values for SMS
        $smsDefaults = [
            'enabled' => '0',
            'provider' => 'twilio',
            'api_key' => '',
            'api_secret' => '',
            'from_number' => '',
        ];

        // Determine which defaults to use based on existing settings
        $defaults = [];
        if (isset($settings['provider']) || isset($settings['twilio_account_sid'])) {
            $defaults = $whatsappDefaults;
        } elseif (isset($settings['driver']) || isset($settings['host'])) {
            $defaults = $emailDefaults;
        } else {
            $defaults = $smsDefaults;
        }

        // Merge with defaults and convert boolean strings
        $formatted = array_merge($defaults, $settings);
        
        foreach ($formatted as $key => $value) {
            // Convert '1'/'0' to boolean for enabled fields
            if ($key === 'enabled') {
                $formatted[$key] = $value === '1' || $value === 1 || $value === true;
            } else {
                $formatted[$key] = $value;
            }
        }

        return $formatted;
    }
}

