<?php

namespace App\Services;

use App\Models\Area;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AreaService
{
    public function create(array $data): Area
    {
        return Area::create([
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'parent_area_id' => $data['parent_area_id'] ?? null,
            'coverage_map' => $data['coverage_map'] ?? null,
            'status' => $data['status'] ?? 'Active',
            'infrastructure' => $data['infrastructure'] ?? null,
            'manager' => $data['manager'] ?? null,
        ]);
    }

    public function update(Area $area, array $data): Area
    {
        // Update other fields
        $area->name = $data['name'] ?? $area->name;
        $area->code = $data['code'] ?? $area->code;
        $area->parent_area_id = $data['parent_area_id'] ?? $area->parent_area_id;
        $area->coverage_map = $data['coverage_map'] ?? $area->coverage_map;
        $area->status = $data['status'] ?? $area->status;
        $area->infrastructure = $data['infrastructure'] ?? $area->infrastructure;
        $area->manager = $data['manager'] ?? $area->manager;

        $area->save();

        return $area;
    }

}
