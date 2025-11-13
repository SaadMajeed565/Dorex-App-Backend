<?php

namespace App\Services;

use App\Models\Equipment;

class EquipmentService
{
    /**
     * Create a new equipment record.
     */
    public function create(array $data): Equipment
    {
        return Equipment::create([
            'name'             => $data['name'],
            'type'             => $data['type'],
            'brand'            => $data['brand'] ?? null,
            'model_no'         => $data['model_no'] ?? null,
            'serial_no'        => $data['serial_no'],
            'mac_address'      => $data['mac_address'] ?? null,
            'firmware_version' => $data['firmware_version'] ?? null,
            'status'           => $data['status'] ?? 'available',
            'notes'            => $data['notes'] ?? null,
        ]);
    }

    /**
     * Update an existing equipment record.
     */
    public function update(Equipment $equipment, array $data): Equipment
    {
        $equipment->fill([
            'name'             => $data['name'] ?? $equipment->name,
            'type'             => $data['type'] ?? $equipment->type,
            'brand'            => $data['brand'] ?? $equipment->brand,
            'model_no'         => $data['model_no'] ?? $equipment->model_no,
            'serial_no'        => $data['serial_no'] ?? $equipment->serial_no,
            'mac_address'      => $data['mac_address'] ?? $equipment->mac_address,
            'firmware_version' => $data['firmware_version'] ?? $equipment->firmware_version,
            'status'           => $data['status'] ?? $equipment->status,
            'notes'            => $data['notes'] ?? $equipment->notes,
        ])->save();

        return $equipment;
    }

    /**
     * Toggle equipment status between 'available' and 'retired'.
     */
    public function toggleStatus(Equipment $equipment): Equipment
    {
        $equipment->status = $equipment->status === 'retired' ? 'available' : 'retired';
        $equipment->save();

        return $equipment;
    }
}
