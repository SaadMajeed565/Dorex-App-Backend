<?php

namespace App\Http\Resources\Equipment;

use App\Http\Resources\BaseResource;

class EquipmentResource extends BaseResource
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
            'name' => $this->name,
            'type' => $this->type,
            'brand' => $this->brand,
            'model_no' => $this->model_no,
            'serial_no' => $this->serial_no,
            'mac_address' => $this->mac_address,
            'firmware_version' => $this->firmware_version,
            'status' => $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

