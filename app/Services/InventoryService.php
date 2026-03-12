<?php

namespace App\Services;

use App\Models\Inventory;

class InventoryService
{
    /**
     * Create a new inventory item.
     */
    public function create(array $data): Inventory
    {
        return Inventory::create([
            'name'       => $data['name'],
            'sku'        => $data['sku'] ?? null,
            'barcode'    => $data['barcode'] ?? null,
            'category'   => $data['category'],
            'location'   => $data['location'] ?? null,
            'quantity'   => $data['quantity'] ?? 0,
            'min_stock'  => $data['min_stock'] ?? null,
            'max_stock'  => $data['max_stock'] ?? null,
            'unit_price' => $data['unit_price'] ?? null,
            'supplier'   => $data['supplier'] ?? null,
            'notes'      => $data['notes'] ?? null,
            // Status will be auto-calculated in the model's boot method
        ]);
    }

    /**
     * Update an existing inventory item.
     */
    public function update(Inventory $inventory, array $data): Inventory
    {
        $inventory->fill([
            'name'       => $data['name'] ?? $inventory->name,
            'sku'        => $data['sku'] ?? $inventory->sku,
            'barcode'    => $data['barcode'] ?? $inventory->barcode,
            'category'   => $data['category'] ?? $inventory->category,
            'location'   => $data['location'] ?? $inventory->location,
            'quantity'   => $data['quantity'] ?? $inventory->quantity,
            'min_stock'  => $data['min_stock'] ?? $inventory->min_stock,
            'max_stock'  => $data['max_stock'] ?? $inventory->max_stock,
            'unit_price' => $data['unit_price'] ?? $inventory->unit_price,
            'supplier'   => $data['supplier'] ?? $inventory->supplier,
            'notes'      => $data['notes'] ?? $inventory->notes,
            // Status will be auto-calculated in the model's boot method
        ])->save();

        return $inventory;
    }

    /**
     * Adjust inventory quantity (add or subtract).
     */
    public function adjustQuantity(Inventory $inventory, int $amount, string $reason = null): Inventory
    {
        $newQuantity = max(0, $inventory->quantity + $amount);
        $inventory->quantity = $newQuantity;
        $inventory->save();

        // Log the adjustment if needed (you can create an inventory_logs table later)
        // InventoryLog::create([
        //     'inventory_id' => $inventory->id,
        //     'adjustment' => $amount,
        //     'quantity_before' => $inventory->quantity - $amount,
        //     'quantity_after' => $newQuantity,
        //     'reason' => $reason,
        // ]);

        return $inventory;
    }

    /**
     * Restore a soft-deleted inventory item.
     */
    public function restore(Inventory $inventory): Inventory
    {
        $inventory->restore();
        return $inventory;
    }
}











