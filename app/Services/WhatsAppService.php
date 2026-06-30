<?php

namespace App\Services;

use App\Models\CommunicationRecipient;
use App\Models\CommunicationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class WhatsAppService
{
    protected ?string $apiUrl = null;
    protected ?string $apiKey = null;
    protected ?string $phoneNumberId = null;
    protected ?string $accessToken = null;
    protected string $provider;
    protected array $settings = [];

    public function __construct()
    {
        $this->loadSettings();
    }

    /**
     * Load settings from database first, fallback to config
     */
    protected function loadSettings(): void
    {
        // Load from database
        $this->settings = CommunicationSetting::getChannelSettings('whatsapp');
        
        // Get provider (from database or config)
        $this->provider = $this->getSetting('provider', config('services.whatsapp.provider', 'twilio'));
        
        // Load other settings
        $this->apiUrl = $this->getSetting('api_url', config('services.whatsapp.api_url'));
        $this->apiKey = $this->getSetting('api_key', config('services.whatsapp.api_key'));
        $this->phoneNumberId = $this->getSetting('phone_number_id', config('services.whatsapp.phone_number_id'));
        $this->accessToken = $this->getSetting('access_token', config('services.whatsapp.access_token'));
    }

    /**
     * Get setting value from database or fallback to default
     */
    protected function getSetting(string $key, $default = null)
    {
        return $this->settings[$key] ?? $default;
    }

    /**
     * Send WhatsApp message to a recipient
     */
    public function sendMessage(string $to, string $message, ?string $templateName = null, ?array $templateParams = [], ?string $templateLanguage = null): array
    {
        try {
            switch ($this->provider) {
                case 'twilio':
                    return $this->sendViaTwilio($to, $message);
                case 'whatsapp_business':
                    return $this->sendViaWhatsAppBusiness($to, $message, $templateName, $templateParams, $templateLanguage);
                case 'green_api':
                    return $this->sendViaGreenAPI($to, $message);
                default:
                    throw new Exception("Unsupported WhatsApp provider: {$this->provider}");
            }
        } catch (Exception $e) {
            Log::error('WhatsApp send error', [
                'to' => $to,
                'error' => $e->getMessage(),
                'provider' => $this->provider,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message_id' => null,
            ];
        }
    }

    /**
     * Send via Twilio WhatsApp API
     */
    protected function sendViaTwilio(string $to, string $message): array
    {
        // Reload settings to get latest from database
        $this->loadSettings();
        
        $accountSid = $this->getSetting('twilio_account_sid', config('services.whatsapp.twilio_account_sid'));
        $authToken = $this->getSetting('twilio_auth_token', config('services.whatsapp.twilio_auth_token'));
        $from = $this->getSetting('twilio_whatsapp_from', config('services.whatsapp.twilio_whatsapp_from'));

        // Remove 'whatsapp:' prefix if present in $from
        $from = str_replace('whatsapp:', '', $from);

        $response = Http::withBasicAuth($accountSid, $authToken)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json", [
                'From' => "whatsapp:{$from}",
                'To' => "whatsapp:{$to}",
                'Body' => $message,
            ]);

        if ($response->successful()) {
            $data = $response->json();
            return [
                'success' => true,
                'message_id' => $data['sid'] ?? null,
                'status' => $data['status'] ?? 'queued',
            ];
        }

        throw new Exception($response->body() ?? 'Twilio API error');
    }

    /**
     * Send via WhatsApp Business API (Meta)
     */
    protected function sendViaWhatsAppBusiness(string $to, string $message, ?string $templateName = null, ?array $templateParams = [], ?string $templateLanguage = null): array
    {
        // Reload settings to get latest from database
        $this->loadSettings();
        
        $phoneNumberId = $this->getSetting('phone_number_id', config('services.whatsapp.phone_number_id'));
        $accessToken = $this->getSetting('access_token', config('services.whatsapp.access_token'));
        
        $to = $this->formatPhoneNumber($to);
        
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
        ];

        // Use template if provided, otherwise send text message
        if ($templateName) {
            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $templateName,
                'language' => ['code' => $templateLanguage ?? 'en_US'],
            ];

            if (!empty($templateParams)) {
                $payload['template']['components'] = [
                    [
                        'type' => 'body',
                        'parameters' => array_map(function ($param) {
                            return ['type' => 'text', 'text' => $param];
                        }, $templateParams),
                    ],
                ];
            }
        } else {
            $payload['type'] = 'text';
            $payload['text'] = ['body' => $message];
        }

        $response = Http::withToken($accessToken)
            ->post("https://graph.facebook.com/v22.0/{$phoneNumberId}/messages", $payload);

        if ($response->successful()) {
            $data = $response->json();
            return [
                'success' => true,
                'message_id' => $data['messages'][0]['id'] ?? null,
                'status' => 'sent',
            ];
        }

        $error = $response->json();
        throw new Exception($error['error']['message'] ?? 'WhatsApp Business API error');
    }

    /**
     * Send via Green API (alternative provider)
     */
    protected function sendViaGreenAPI(string $to, string $message): array
    {
        // Reload settings to get latest from database
        $this->loadSettings();
        
        $instanceId = $this->getSetting('green_api_instance_id', config('services.whatsapp.green_api_instance_id'));
        $apiTokenInstance = $this->getSetting('green_api_token', config('services.whatsapp.green_api_token'));

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post("https://api.green-api.com/waInstance{$instanceId}/sendMessage/{$apiTokenInstance}", [
            'chatId' => "{$to}@c.us",
            'message' => $message,
        ]);

        if ($response->successful()) {
            $data = $response->json();
            return [
                'success' => true,
                'message_id' => $data['idMessage'] ?? null,
                'status' => 'sent',
            ];
        }

        throw new Exception($response->body() ?? 'Green API error');
    }

    /**
     * Format phone number to international format
     */
    protected function formatPhoneNumber(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If doesn't start with country code, assume default (you can configure this)
        $defaultCountryCode = $this->getSetting('default_country_code', config('services.whatsapp.default_country_code', '1'));
        
        if (!str_starts_with($phone, $defaultCountryCode) && strlen($phone) < 12) {
            $phone = $defaultCountryCode . $phone;
        }
        
        return $phone;
    }

    /**
     * Verify webhook request signature based on the active provider
     */
    public function verifyWebhookSignature(Request $request): bool
    {
        $this->loadSettings();

        switch ($this->provider) {
            case 'twilio':
                return $this->verifyTwilioSignature($request);

            case 'whatsapp_business':
                return $this->verifyWhatsAppBusinessSignature($request);

            case 'green_api':
                return $this->verifyGreenAPISignature($request);

            default:
                return false;
        }
    }

    /**
     * Verify Twilio webhook signature using X-Twilio-Signature
     */
    protected function verifyTwilioSignature(Request $request): bool
    {
        $signature = $request->header('X-Twilio-Signature');
        $authToken = $this->getSetting('twilio_auth_token', config('services.whatsapp.twilio_auth_token'));

        if (empty($signature) || empty($authToken)) {
            return false;
        }

        $url = $request->fullUrl();
        $body = $request->getContent();

        $expected = base64_encode(hash_hmac('sha256', $url . $body, $authToken, true));

        return hash_equals($expected, $signature);
    }

    /**
     * Verify WhatsApp Business API webhook signature using X-Hub-Signature-256
     */
    protected function verifyWhatsAppBusinessSignature(Request $request): bool
    {
        $signature = $request->header('X-Hub-Signature-256');
        $appSecret = $this->getSetting('access_token', config('services.whatsapp.access_token'));

        if (empty($signature) || empty($appSecret)) {
            return false;
        }

        $body = $request->getContent();
        $expected = 'sha256=' . hash_hmac('sha256', $body, $appSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Verify Green API webhook using a shared token passed in the request
     */
    protected function verifyGreenAPISignature(Request $request): bool
    {
        $token = $request->query('token') ?? $request->header('X-Webhook-Token');
        $expectedToken = $this->getSetting('green_api_token', config('services.whatsapp.green_api_token'));

        if (empty($token) || empty($expectedToken)) {
            return false;
        }

        return hash_equals($expectedToken, $token);
    }

    /**
     * Update recipient status based on webhook data
     */
    public function updateRecipientStatus(CommunicationRecipient $recipient, string $status, ?string $messageId = null): void
    {
        $updateData = ['status' => $status];
        
        if ($messageId) {
            $updateData['message_id'] = $messageId;
        }
        
        switch ($status) {
            case 'sent':
                $updateData['sent_at'] = now();
                break;
            case 'delivered':
                $updateData['delivered_at'] = now();
                break;
            case 'read':
            case 'opened':
                $updateData['opened_at'] = now();
                break;
            case 'failed':
                // Keep error message if available
                break;
        }
        
        $recipient->update($updateData);
    }

    /**
     * Check if WhatsApp service is configured
     */
    public function isConfigured(): bool
    {
        // First check if WhatsApp is enabled in database settings
        $enabled = $this->getSetting('enabled', '0');
        if ($enabled === '0' || $enabled === false || $enabled === 'false') {
            return false;
        }

        // Reload settings to get latest from database
        $this->loadSettings();

        // Check based on provider
        switch ($this->provider) {
            case 'whatsapp_business':
                $phoneNumberId = $this->getSetting('phone_number_id', config('services.whatsapp.phone_number_id'));
                $accessToken = $this->getSetting('access_token', config('services.whatsapp.access_token'));
                return !empty($phoneNumberId) && !empty($accessToken);
            
            case 'twilio':
                $accountSid = $this->getSetting('twilio_account_sid', config('services.whatsapp.twilio_account_sid'));
                $authToken = $this->getSetting('twilio_auth_token', config('services.whatsapp.twilio_auth_token'));
                $from = $this->getSetting('twilio_whatsapp_from', config('services.whatsapp.twilio_whatsapp_from'));
                return !empty($accountSid) && !empty($authToken) && !empty($from);
            
            case 'green_api':
                $instanceId = $this->getSetting('green_api_instance_id', config('services.whatsapp.green_api_instance_id'));
                $apiToken = $this->getSetting('green_api_token', config('services.whatsapp.green_api_token'));
                return !empty($instanceId) && !empty($apiToken);
            
            default:
                return !empty($this->apiUrl) && !empty($this->apiKey);
        }
    }
}

