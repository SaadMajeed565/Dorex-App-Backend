<?php

namespace App\Http\Resources\Account;

use App\Http\Resources\BaseResource;

class AccountResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  mixed  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee' => [
                'id' => $this->employee->id ?? null,
                'name' => $this->employee->user->name ?? null,
                'email' => $this->employee->user->email ?? null,
                'designation' => $this->employee->designation ?? null,
            ],
            'account_number' => $this->account_number,
            'opening_balance' => (float) $this->opening_balance,
            'current_balance' => (float) $this->current_balance,
            'status' => $this->status,
            'activated_at' => $this->activated_at?->toDateTimeString(),
            'notes' => $this->notes,
            'total_collections' => $this->whenLoaded('payments', function () {
                return (float) $this->total_collections;
            }),
            'total_collections_count' => $this->whenLoaded('payments', function () {
                return $this->total_collections_count;
            }),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

