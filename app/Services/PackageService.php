<?php

namespace App\Services;

use App\Models\Package;
use App\Models\PackageSnapshot;
use Illuminate\Support\Facades\DB;

class PackageService
{
    /**
     * Create a new package and its initial snapshot.
     */
    public function create(array $data): Package
    {
        return DB::transaction(function () use ($data) {
            $package = Package::create([
                'company_name'   => $data['company_name'],
                'name'           => $data['name'],
                'description'    => $data['description'] ?? null,
                'speed'          => $data['speed'],
                'purchase_price' => $data['purchase_price'],
                'sale_price'     => $data['sale_price'],
                'is_active'      => $data['is_active'] ?? true,
            ]);

            // Create initial snapshot (version 1)
            $this->createSnapshot($package);

            return $package;
        });
    }

    /**
     * Update an existing package.
     * If price or important fields change, create a new snapshot.
     */
    public function update(Package $package, array $data): Package
    {
        return DB::transaction(function () use ($package, $data) {
            // Check if price or significant fields are changing
            $priceChanged = isset($data['sale_price']) && 
                           $data['sale_price'] != $package->sale_price;
            
            $purchasePriceChanged = isset($data['purchase_price']) && 
                                   $data['purchase_price'] != $package->purchase_price;

            // Update package
            $package->company_name   = $data['company_name'] ?? $package->company_name;
            $package->name           = $data['name'] ?? $package->name;
            $package->description    = $data['description'] ?? $package->description;
            $package->speed          = $data['speed'] ?? $package->speed;
            $package->purchase_price = $data['purchase_price'] ?? $package->purchase_price;
            $package->sale_price     = $data['sale_price'] ?? $package->sale_price;
            $package->is_active      = $data['is_active'] ?? $package->is_active;

            $package->save();

            // If price changed, create new snapshot for future billing periods
            if ($priceChanged || $purchasePriceChanged) {
                $this->createSnapshot($package);
            }

            return $package;
        });
    }

    /**
     * Create a new snapshot for a package.
     * Closes the previous active snapshot and creates a new one.
     */
    protected function createSnapshot(Package $package): PackageSnapshot
    {
        // Close current active snapshot if exists
        PackageSnapshot::where('package_id', $package->id)
            ->whereNull('effective_to')
            ->update(['effective_to' => now()]);

        // Get next version number
        $nextVersion = PackageSnapshot::where('package_id', $package->id)
            ->max('version') ?? 0;
        $nextVersion += 1;

        // Create new snapshot
        return PackageSnapshot::create([
            'package_id' => $package->id,
            'version' => $nextVersion,
            'effective_from' => now(),
            'name' => $package->name,
            'company_name' => $package->company_name,
            'description' => $package->description,
            'speed' => $package->speed,
            'purchase_price' => $package->purchase_price,
            'sale_price' => $package->sale_price,
        ]);
    }

    /**
     * Get or create active snapshot for a package.
     * If no active snapshot exists, creates one.
     */
    public function getOrCreateActiveSnapshot(Package $package): PackageSnapshot
    {
        $snapshot = PackageSnapshot::where('package_id', $package->id)
            ->whereNull('effective_to')
            ->first();

        if (!$snapshot) {
            $snapshot = $this->createSnapshot($package);
        }

        return $snapshot;
    }

    /**
     * Toggle package status.
     */
    public function toggleStatus(Package $package): Package
    {
        $package->is_active = !$package->is_active;
        $package->save();

        return $package;
    }
}
