<?php

namespace App\Http\Resources\Payment;

use App\Http\Resources\BaseResource;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\Account\AccountResource;
use App\Http\Resources\InvoiceResource;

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
            'account' => new AccountResource($this->whenLoaded('account')),
            // Invoice this payment is applied to
            'invoice' => $this->whenLoaded('invoice', function () {
                return new InvoiceResource($this->invoice);
            }),
            'invoice_id' => $this->invoice_id,

            // Payment details
            'amount' => $this->amount,
            'balance_after' => $this->balance_after,
            'discount' => $this->discount,
            'late_fee' => $this->late_fee,
            'slip_no' => $this->slip_no,
            'pay_date' => $this->pay_date?->toDateTimeString(),

            // Status - from database field
            'status' => $this->status ?? 'paid',

            // Flat IDs for backward compatibility
            'customer_id' => $this->customer_id,
            'employee_id' => $this->employee_id,
            'account_id' => $this->account_id,

            // Timestamps
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'deleted_at' => $this->deleted_at?->toDateTimeString()
        ];
    }
}
