<?php

namespace App\Http\Resources\Complaint;

use App\Http\Resources\BaseResource;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Employee\EmployeeResource;

class ComplaintResource extends BaseResource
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
            'assigned_employee' => new EmployeeResource($this->whenLoaded('assignedEmployee')),

            // Complaint details
            'subject' => $this->subject,
            'description' => $this->description,
            'priority' => $this->priority,
            'category' => $this->category,
            'status' => $this->status,
            'resolution' => $this->resolution,

            // Timestamps
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

