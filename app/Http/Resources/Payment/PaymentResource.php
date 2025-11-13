<?php

namespace App\Http\Resources\Payment;

use App\Http\Resources\BaseResource;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\Subscription\SubscriptionResource;

class PaymentResource extends BaseResource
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

            // Relationships
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'subscription' => new SubscriptionResource($this->whenLoaded('subscription')),
            // 'payment_mode' => new PaymentModeResource($this->whenLoaded('paymentMode')), // optional

            // Payment details
            'amount' => $this->amount,
            'balance_after' => $this->balance_after,
            'discount' => $this->discount,
            'late_fee' => $this->late_fee,
            'slip_no' => $this->slip_no,

            // Timestamps
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'deleted_at' => $this->deleted_at?->toDateTimeString()
        ];
    }
}

