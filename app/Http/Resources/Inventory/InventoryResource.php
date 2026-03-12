<?php

namespace App\Http\Resources\Inventory;

use App\Http\Resources\BaseResource;

class InventoryResource extends BaseResource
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
            'id'         => $this->id,
            'name'       => $this->name,
            'sku'        => $this->sku,
            'barcode'    => $this->barcode,
            'category'   => $this->category,
            'location'   => $this->location,
            'quantity'   => $this->quantity,
            'min_stock'  => $this->min_stock,
            'max_stock'  => $this->max_stock,
            'unit_price' => $this->unit_price ? (float) $this->unit_price : null,
            'status'     => $this->status,
            'supplier'   => $this->supplier,
            'notes'      => $this->notes,
            'is_low_stock' => $this->is_low_stock,
            'is_out_of_stock' => $this->is_out_of_stock,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'deleted_at' => $this->deleted_at?->toDateTimeString(),
        ];
    }
}











