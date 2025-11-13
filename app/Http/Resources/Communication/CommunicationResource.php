<?php

namespace App\Http\Resources\Communication;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'recipient_type' => $this->recipient_type,
            'subject' => $this->subject,
            'message' => $this->message,
            'send_immediately' => $this->send_immediately,
            'scheduled_at' => $this->scheduled_at?->toISOString(),
            'scheduledDate' => $this->scheduled_at?->format('Y-m-d H:i:s'),
            'status' => $this->status,
            'sent_at' => $this->sent_at?->toISOString(),
            'sentDate' => $this->sent_at?->format('Y-m-d H:i:s'),
            'open_rate' => $this->open_rate ? (float) $this->open_rate : null,
            'openRate' => $this->open_rate ? (float) $this->open_rate : null,
            'click_rate' => $this->click_rate ? (float) $this->click_rate : null,
            'clickRate' => $this->click_rate ? (float) $this->click_rate : null,
            'total_recipients' => $this->total_recipients,
            'delivered_count' => $this->delivered_count,
            'opened_count' => $this->opened_count,
            'clicked_count' => $this->clicked_count,
            'failed_count' => $this->failed_count,
            'template_id' => $this->template_id,
            'template_variables' => $this->template_variables ?? [],
            'template' => $this->whenLoaded('template', function () {
                return [
                    'id' => $this->template->id,
                    'name' => $this->template->name,
                    'channel' => $this->template->channel,
                    'subject' => $this->template->subject,
                    'body' => $this->template->body,
                    'variables' => $this->template->variableList(),
                ];
            }),
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', function () {
                return [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                    'email' => $this->creator->email,
                ];
            }),
            'recipients' => $this->whenLoaded('recipients', function () {
                return $this->recipients->map(function ($recipient) {
                    return [
                        'id' => $recipient->id,
                        'recipient_id' => $recipient->recipient_id,
                        'recipient_type' => $recipient->recipient_type,
                        'status' => $recipient->status,
                        'message_id' => $recipient->message_id,
                        'sent_at' => $recipient->sent_at?->toISOString(),
                        'delivered_at' => $recipient->delivered_at?->toISOString(),
                        'opened_at' => $recipient->opened_at?->toISOString(),
                        'error_message' => $recipient->error_message,
                        'recipient' => $this->getRecipientName($recipient),
                    ];
                });
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Get recipient name from polymorphic relationship.
     */
    private function getRecipientName($recipient): string
    {
        try {
            if ($recipient->recipient_type === 'App\\Models\\Customer') {
                return $recipient->recipient->user->name ?? 'Unknown Customer';
            } elseif ($recipient->recipient_type === 'App\\Models\\Employee') {
                return $recipient->recipient->user->name ?? 'Unknown Employee';
            }
        } catch (\Exception $e) {
            // If relationship fails, return unknown
        }
        return 'Unknown';
    }
}
