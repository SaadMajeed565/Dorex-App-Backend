<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'formatted_number' => $this->formatted_number,
            
            // Customer info
            'customer_id' => $this->customer_id,
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->user->name ?? 'Unknown',
                    'email' => $this->customer->user->email ?? null,
                    'phone' => $this->customer->user->phone ?? null,
                    'address' => $this->customer->user->address ?? null,
                ];
            }),
            
            // Subscription info
            'subscription_id' => $this->subscription_id,
            'subscription' => $this->whenLoaded('subscription', function () {
                return [
                    'id' => $this->subscription->id,
                    'package_name' => $this->subscription->package_snapshot['name'] ?? $this->subscription->package->name ?? 'N/A',
                    'status' => $this->subscription->status,
                ];
            }),
            
            // Payment info
            'payment_id' => $this->payment_id,
            'payment' => $this->whenLoaded('payment', function () {
                return [
                    'id' => $this->payment->id,
                    'amount' => $this->payment->amount,
                    'status' => $this->payment->status,
                    'pay_date' => $this->payment->pay_date?->format('Y-m-d'),
                ];
            }),
            
            // Invoice items
            'items' => $this->items,
            
            // Totals
            'subtotal' => (float) $this->subtotal,
            'tax_rate' => (float) $this->tax_rate,
            'tax_amount' => (float) $this->tax_amount,
            'discount_amount' => (float) $this->discount_amount,
            'discount_type' => $this->discount_type,
            'total' => (float) $this->total,
            'amount_due' => (float) $this->amount_due,
            'currency' => $this->currency,
            
            // Status and dates
            'status' => $this->status,
            'status_label' => ucfirst($this->status),
            'status_color' => $this->getStatusColor(),
            'delivery_status' => $this->delivery_status,
            'delivery_status_label' => ucfirst($this->delivery_status ?? 'draft'),
            'issue_date' => $this->issue_date?->format('Y-m-d H:i:s'),
            'due_date' => $this->due_date?->format('Y-m-d H:i:s'),
            'sent_at' => $this->sent_at?->format('Y-m-d H:i:s'),
            'paid_at' => $this->paid_at?->format('Y-m-d H:i:s'),
            
            // Additional info
            'notes' => $this->notes,
            'terms' => $this->terms,
            
            // Flags
            'is_draft' => $this->isDraft(),
            'is_sent' => $this->isSent(),
            'is_unpaid' => $this->isUnpaid(),
            'is_paid' => $this->isPaid(),
            'is_overdue' => $this->isOverdue(),
            'is_cancelled' => $this->isCancelled(),
            'can_be_edited' => $this->canBeEdited(),
            'can_be_sent' => $this->canBeSent(),
            'can_be_paid' => $this->canBePaid(),
            
            // Creator info
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', function () {
                return [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ];
            }),
            
            // Timestamps
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Get the status color for UI.
     */
    protected function getStatusColor(): string
    {
        return match ($this->status) {
            'unpaid' => 'blue',
            'paid' => 'green',
            'partial' => 'yellow',
            'overdue' => 'red',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }
}

