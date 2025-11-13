<?php

namespace App\Jobs;

use App\Models\CommunicationRecipient;
use App\Models\CommunicationTemplate;
use App\Services\EmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendEmailMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public CommunicationRecipient $recipient
    ) {
        $this->onQueue(config('queue.connections.emails.queue', 'default'));
    }

    /**
     * Execute the job.
     */
    public function handle(EmailService $emailService): void
    {
        try {
            if (!$emailService->isEnabled()) {
                throw new \Exception('Email channel is disabled.');
            }

            $communication = $this->recipient->communication()
                ->with(['template', 'creator'])
                ->first();

            if (!$communication) {
                throw new \Exception('Communication not found for recipient.');
            }

            $emailAddress = $this->getEmailAddress();

            if (!$emailAddress) {
                throw new \Exception('No email address available for recipient.');
            }

            $template = $communication->template;
            $baseVariables = $communication->template_variables ?? [];

            if ($template) {
                $resolvedVariables = $this->resolveTemplateVariables($template, $baseVariables, $communication);
                $subject = $template->renderSubject($resolvedVariables) ?: ($communication->subject ?: 'Notification');
                $body = $template->renderBody($resolvedVariables) ?: ($communication->message ?: '');
            } else {
                $subject = $communication->subject ?: 'Notification';
                $body = $communication->message ?: '';
            }

            $body = $this->prepareHtmlBody($body);

            $emailService->send($emailAddress, $subject, $body);

            $this->recipient->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info('Email message sent successfully', [
                'recipient_id' => $this->recipient->id,
                'communication_id' => $communication->id,
                'email' => $emailAddress,
            ]);

            $this->updateCommunicationStatus($communication);
        } catch (\Throwable $e) {
            $this->recipient->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Email message job failed', [
                'recipient_id' => $this->recipient->id,
                'error' => $e->getMessage(),
            ]);

            $communication = $this->recipient->communication()
                ->with('recipients')
                ->first();

            if ($communication) {
                $this->updateCommunicationStatus($communication);
            }

            throw $e;
        }
    }

    protected function updateCommunicationStatus($communication): void
    {
        $recipients = $communication->recipients;
        $total = $recipients->count();
        $sent = $recipients->where('status', 'sent')->count();
        $failed = $recipients->where('status', 'failed')->count();
        $pending = $recipients->where('status', 'pending')->count();

        $communication->update([
            'delivered_count' => $sent,
            'failed_count' => $failed,
        ]);

        if ($pending === 0) {
            $communication->update([
                'status' => $sent > 0 ? 'Sent' : 'Failed',
                'sent_at' => $communication->sent_at ?? now(),
            ]);
        }
    }

    protected function getEmailAddress(): ?string
    {
        $recipient = $this->recipient->recipient;

        if (!$recipient) {
            return null;
        }

        if (method_exists($recipient, 'loadMissing')) {
            $recipient->loadMissing('user');
        }

        $user = $recipient->user ?? null;

        if ($user && !empty($user->email)) {
            return $user->email;
        }

        if (!empty($recipient->email)) {
            return $recipient->email;
        }

        return null;
    }

    protected function prepareHtmlBody(string $body): string
    {
        if ($body === '') {
            return '';
        }

        // If body already contains HTML tags, use as-is; otherwise convert newlines.
        if ($body !== strip_tags($body)) {
            return $body;
        }

        return nl2br(e($body));
    }

    protected function resolveTemplateVariables(CommunicationTemplate $template, array $baseVariables, $communication): array
    {
        $variables = $baseVariables;

        if (method_exists($this->recipient->recipient, 'loadMissing')) {
            $this->recipient->recipient->loadMissing('user');
        }

        if ($communication && method_exists($communication, 'loadMissing')) {
            $communication->loadMissing('creator');
        }

        $context = [
            'recipient' => $this->recipient->recipient,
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

