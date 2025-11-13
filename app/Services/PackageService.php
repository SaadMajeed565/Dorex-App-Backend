<?php

namespace App\Services;

use App\Models\Package;

class PackageService
{
    /**
     * Create a new package.
     */
    public function create(array $data): Package
    {
        return Package::create([
            'company_name'   => $data['company_name'],
            'name'           => $data['name'],
            'description'    => $data['description'] ?? null,
            'speed'          => $data['speed'],
            'purchase_price' => $data['purchase_price'],
            'sale_price'     => $data['sale_price'],
            'is_active'      => $data['is_active'],
        ]);
    }

    /**
     * Update an existing package.
     */
    public function update(Package $package, array $data): Package
    {
        $package->company_name   = $data['company_name'] ?? $package->company_name;
        $package->name           = $data['name'] ?? $package->name;
        $package->description    = $data['description'] ?? $package->description;
        $package->speed          = $data['speed'] ?? $package->speed;
        $package->purchase_price = $data['purchase_price'] ?? $package->purchase_price;
        $package->sale_price     = $data['sale_price'] ?? $package->sale_price;
        $package->is_active      = $data['is_active'] ?? $package->is_active;

        $package->save();

        return $package;
    }

    /**
     * Optionally, you can add helper methods, e.g., toggle status.
     */
    public function toggleStatus(Package $package): Package
    {
        $package->is_active = !$package->is_active;
        $package->save();

        return $package;
    }
}
