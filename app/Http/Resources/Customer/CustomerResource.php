<?php

namespace App\Http\Resources\Customer;

use App\Http\Resources\BaseResource;
use App\Http\Resources\User\UserResource;

class CustomerResource extends BaseResource
{
    public function toArray($request): array
    {
        // Use the related user for parent fields
        $data = (new UserResource($this->user))->toArray($request) ?? [];

        // Add employee-specific fields
        $data['customer'] = [
            'id'             => $this->id,
            'fee_amount'     => $this->fee_amount,
            'payment_date'   => $this->payment_date,
            'panel_id'       => $this->panel_id,
            'panel_password' => $this->panel_password,
        ];

        return $data;
    }
}

