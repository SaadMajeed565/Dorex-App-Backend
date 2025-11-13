<?php

namespace App\Jobs;

use App\Models\CommunicationRecipient;
use App\Models\CommunicationTemplate;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public CommunicationRecipient $recipient
    ) {
        // Set queue connection if configured
        $this->onQueue(config('queue.connections.whatsapp.queue', 'default'));
    }

    /**
     * Execute the job.
     */
    public function handle(WhatsAppService $whatsAppService): void
    {
        try {
            // Get phone number from recipient
            $phoneNumber = $this->getPhoneNumber();
            
            if (!$phoneNumber) {
                throw new \Exception('No phone number found for recipient');
            }

            $communication = $this->recipient->communication()->with(['template', 'creator'])->first();

            if (!$communication) {
                throw new \Exception('Communication not found for recipient');
            }

            $template = $communication->template;
            $templateVariables = $communication->template_variables ?? [];

            if ($template && $communication->type === 'WhatsApp') {
                $templateVariables = $this->resolveTemplateVariables($template, $templateVariables, $communication);
                $templateName = $template->provider_template_name;

                if (empty($templateName)) {
                    throw new \Exception('WhatsApp template name is not configured.');
                }

                $messageBody = $template->renderBody($templateVariables) ?? $communication->message ?? '';
                $templateParams = $template->mapVariablesForProvider($templateVariables);
                $templateLanguage = $template->template_language ?: 'en_US';

                $result = $whatsAppService->sendMessage($phoneNumber, $messageBody, $templateName, $templateParams, $templateLanguage);
            } else {
                if ($template) {
                    $templateVariables = $this->resolveTemplateVariables($template, $templateVariables, $communication);
                    $messageBody = $template->renderBody($templateVariables) ?? $communication->message ?? '';
                    $templateParams = $template->mapVariablesForProvider($templateVariables);
                }

                // Fallback to plain text message (should not happen for WhatsApp in production)
                $fullMessage = $communication->subject
                    ? "*{$communication->subject}*\n\n{$communication->message}"
                    : ($communication->message ?? '');

                $result = $whatsAppService->sendMessage($phoneNumber, $fullMessage);
            }

            if ($result['success']) {
                // Update recipient status with message ID
                $this->recipient->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'message_id' => $result['message_id'] ?? null,
                ]);

                Log::info('WhatsApp message sent successfully', [
                    'recipient_id' => $this->recipient->id,
                    'message_id' => $result['message_id'],
                    'template' => $template?->provider_template_name,
                ]);
                
                // Update communication status if all messages are sent
                $this->updateCommunicationStatus();
            } else {
                // Update recipient status to failed
                $this->recipient->update([
                    'status' => 'failed',
                    'error_message' => $result['error'] ?? 'Unknown error',
                ]);

                Log::error('WhatsApp message failed', [
                    'recipient_id' => $this->recipient->id,
                    'error' => $result['error'] ?? 'Unknown error',
                    'template' => $template?->provider_template_name,
                ]);
                
                // Update communication status
                $this->updateCommunicationStatus();
            }
        } catch (\Exception $e) {
            // Update recipient status to failed
            $this->recipient->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('WhatsApp message job failed', [
                'recipient_id' => $this->recipient->id,
                'error' => $e->getMessage(),
            ]);
            
            // Update communication status
            $this->updateCommunicationStatus();

            throw $e;
        }
    }
    
    /**
     * Update communication status based on recipient statuses
     */
    protected function updateCommunicationStatus(): void
    {
        $communication = $this->recipient->communication;
        
        if (!$communication) {
            return;
        }
        
        $recipients = $communication->recipients;
        $totalRecipients = $recipients->count();
        $sentCount = $recipients->where('status', 'sent')->count();
        $failedCount = $recipients->where('status', 'failed')->count();
        $pendingCount = $recipients->where('status', 'pending')->count();
        
        // Update communication counts
        $communication->update([
            'delivered_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
        
        // Update communication status
        if ($pendingCount === 0) {
            // All messages have been processed
            if ($sentCount > 0) {
                // At least some messages were sent
                $communication->update([
                    'status' => 'Sent',
                    'sent_at' => $communication->sent_at ?? now(),
                ]);
            } elseif ($failedCount === $totalRecipients) {
                // All messages failed
                $communication->update([
                    'status' => 'Failed',
                ]);
            }
        }
        // If there are still pending messages, keep status as 'Sending'
    }

    /**
     * Get phone number from recipient
     */
    protected function getPhoneNumber(): ?string
    {
        $recipient = $this->recipient->recipient;
        
        if (!$recipient) {
            return null;
        }

        // If recipient is Customer, get phone from user
        if ($this->recipient->recipient_type === 'App\\Models\\Customer') {
            return $recipient->user->phone ?? null;
        }

        // If recipient is Employee, get phone from user
        if ($this->recipient->recipient_type === 'App\\Models\\Employee') {
            return $recipient->user->phone ?? null;
        }

        return null;
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        $this->recipient->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);

        Log::error('WhatsApp message job permanently failed', [
            'recipient_id' => $this->recipient->id,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * Resolve template variables automatically from communication and recipient context.
     */
    protected function resolveTemplateVariables(CommunicationTemplate $template, array $baseVariables, $communication): array
    {
        $variables = $baseVariables;
        $recipientModel = $this->recipient->recipient;

        if ($recipientModel && method_exists($recipientModel, 'loadMissing')) {
            $recipientModel->loadMissing('user');
        }

        if ($communication && method_exists($communication, 'loadMissing')) {
            $communication->loadMissing('creator');
        }

        $context = [
            'recipient' => $recipientModel,
            'communication' => $communication,
        ];

        foreach ($template->variableList() as $definition) {
            $name = $definition['name'] ?? null;
            if (!$name) {
                continue;
            }

            $value = $variables[$name] ?? null;

            if (($value === null || $value === '') && !empty($definition['source'])) {
                $value = data_get($context, $definition['source']);
            }

            if (($value === null || $value === '') && array_key_exists('default', $definition)) {
                $value = $definition['default'];
            }

            if (($definition['required'] ?? false) && ($value === null || $value === '')) {
                throw new \Exception(($definition['label'] ?? $name) . ' is required for template ' . $template->name);
            }

            if ($value !== null && $value !== '') {
                $variables[$name] = (string) $value;
            }
        }

        return $variables;
    }
}

