<?php

namespace App\Http\Resources\Package;

use App\Http\Resources\BaseResource;

class PackageResource extends BaseResource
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
            'company_name' => $this->company_name,
            'name' => $this->name,
            'description' => $this->description,
            'speed' => $this->speed,
            'purchase_price' => $this->purchase_price,
            'sale_price' => $this->sale_price,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}

