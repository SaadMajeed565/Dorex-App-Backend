<?php

namespace App\Http\Resources\Subscription;

use App\Http\Resources\BaseResource;

class SubscriptionResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,

            // Flat IDs for backward compatibility
            'customer_id' => $this->customer_id,
            'package_id' => $this->package_id,
            'supervisor_id' => $this->supervisor_id,

            // Customer info (if loaded)
            'customer' => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->user?->name,
                'email' => $this->customer?->user?->email,
            ],

            // Package info (if loaded)
            'package' => [
                'id' => $this->package?->id,
                'name' => $this->package?->name,
                'speed' => $this->package?->speed,
                'sale_price' => $this->package?->sale_price,
            ],

            // Supervisor info (if loaded)
            'supervisor' => [
                'id' => $this->supervisor?->id,
                'name' => $this->supervisor?->name,
                'email' => $this->supervisor?->email,
            ],

            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'status' => $this->status,

            // Snapshot (if stored)
            'package_snapshot' => $this->package_snapshot,

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'deleted_at' => $this->deleted_at?->toDateTimeString(),
        ];
    }
}

