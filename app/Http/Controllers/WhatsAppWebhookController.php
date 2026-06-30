<?php

namespace App\Http\Controllers;

use App\Models\CommunicationRecipient;
use App\Models\CommunicationSetting;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Handle WhatsApp webhook for message status updates
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        try {
            $whatsAppService = app(WhatsAppService::class);

            if (!$whatsAppService->verifyWebhookSignature($request)) {
                Log::warning('WhatsApp webhook signature verification failed');
                return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
            }

            $data = $request->all();
            
            Log::info('WhatsApp webhook received', ['data' => $data]);

            // Handle different webhook formats based on provider
            $provider = CommunicationSetting::getValue('whatsapp', 'provider', config('services.whatsapp.provider', 'twilio'));

            switch ($provider) {
                case 'twilio':
                    $this->handleTwilioWebhook($data, $whatsAppService);
                    break;
                case 'whatsapp_business':
                    $this->handleWhatsAppBusinessWebhook($data, $whatsAppService);
                    break;
                case 'green_api':
                    $this->handleGreenAPIWebhook($data, $whatsAppService);
                    break;
            }

            return response()->json(['status' => 'success'], 200);
        } catch (\Exception $e) {
            Log::error('WhatsApp webhook error', [
                'error' => $e->getMessage(),
                'data' => $request->all(),
            ]);

            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Handle Twilio webhook
     */
    protected function handleTwilioWebhook(array $data, WhatsAppService $whatsAppService): void
    {
        $messageSid = $data['MessageSid'] ?? null;
        $status = $data['MessageStatus'] ?? null;

        if (!$messageSid || !$status) {
            return;
        }

        // Find recipient by message_id
        $recipient = CommunicationRecipient::where('message_id', $messageSid)->first();

        if ($recipient) {
            $statusMap = [
                'queued' => 'pending',
                'sent' => 'sent',
                'delivered' => 'delivered',
                'read' => 'opened',
                'failed' => 'failed',
            ];

            $mappedStatus = $statusMap[$status] ?? $status;
            $whatsAppService->updateRecipientStatus($recipient, $mappedStatus, $messageSid);
        }
    }

    /**
     * Handle WhatsApp Business API webhook
     */
    protected function handleWhatsAppBusinessWebhook(array $data, WhatsAppService $whatsAppService): void
    {
        // Handle WhatsApp Business API webhook format
        if (isset($data['entry'][0]['changes'][0]['value']['statuses'])) {
            $statuses = $data['entry'][0]['changes'][0]['value']['statuses'];
            
            foreach ($statuses as $statusData) {
                $messageId = $statusData['id'] ?? null;
                $status = $statusData['status'] ?? null;
                $recipientPhone = $statusData['recipient_id'] ?? null;

                if ($messageId && $status) {
                    // Find recipient by message_id or phone number
                    $recipient = CommunicationRecipient::whereHas('recipient', function ($query) use ($recipientPhone) {
                        $query->whereHas('user', function ($q) use ($recipientPhone) {
                            $q->where('phone', 'like', "%{$recipientPhone}%");
                        });
                    })->first();

                    if ($recipient) {
                        $statusMap = [
                            'sent' => 'sent',
                            'delivered' => 'delivered',
                            'read' => 'opened',
                            'failed' => 'failed',
                        ];

                        $mappedStatus = $statusMap[$status] ?? $status;
                        $whatsAppService->updateRecipientStatus($recipient, $mappedStatus, $messageId);
                    }
                }
            }
        }
    }

    /**
     * Handle Green API webhook
     */
    protected function handleGreenAPIWebhook(array $data, WhatsAppService $whatsAppService): void
    {
        $typeWebhook = $data['typeWebhook'] ?? null;
        $messageData = $data['messageData'] ?? null;

        if ($typeWebhook !== 'outgoingMessageStatus' || !$messageData) {
            return;
        }

        $messageId = $messageData['idMessage'] ?? null;
        $status = $messageData['status'] ?? null;

        if (!$messageId || !$status) {
            return;
        }

        // Find recipient by message_id
        $recipient = CommunicationRecipient::where('message_id', $messageId)->first();

        if ($recipient) {
            $statusMap = [
                'sent' => 'sent',
                'delivered' => 'delivered',
                'read' => 'opened',
                'failed' => 'failed',
            ];

            $mappedStatus = $statusMap[$status] ?? $status;
            $whatsAppService->updateRecipientStatus($recipient, $mappedStatus, $messageId);
        }
    }

    /**
     * Verify webhook (for WhatsApp Business API)
     */
    public function verifyWebhook(Request $request): JsonResponse
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $verifyToken = CommunicationSetting::getValue('whatsapp', 'webhook_verify_token', config('services.whatsapp.webhook_verify_token'));

        if ($mode === 'subscribe' && $token === $verifyToken) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response()->json(['error' => 'Invalid verification'], 403);
    }
}

