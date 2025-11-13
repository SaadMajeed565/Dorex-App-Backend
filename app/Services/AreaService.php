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
            'parent_area_id' => $data['parent_area_id'],
            'coverage_map' => $data['coverage_map']
        ]);
    }

    public function update(Area $area, array $data): Area
    {
        // Update other fields
        $area->name = $data['name'] ?? $area->name;
        $area->parent_area_id = $data['parent_area_id'] ?? $area->parent_area_id;
        $area->coverage_map = $data['coverage_map'] ?? $area->coverage_map;

        $area->save();

        return $area;
    }

}
