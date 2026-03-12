<?php

namespace App\Http\Resources\Customer;

use App\Http\Resources\BaseResource;
use App\Http\Resources\User\UserResource;

class CustomerResource extends BaseResource
{
    public function toArray($request): array
    {
        // Use the related user for parent fields
        $data = (new UserResource($this->user))->toArray($request) ?? [];

        // Add customer-specific fields
        $data['customer'] = [
            'id'             => $this->id,
            'username'       => $this->username,
            'fee_amount'     => $this->fee_amount,
            'payment_date'   => $this->payment_date,
            'panel_id'       => $this->panel_id,
            'panel_password' => $this->panel_password,
            'balance' => $this->outstanding_balance,
        ];
        
        // Also add username to the root level for easier access
        $data['username'] = $this->username;
        
        // Include active subscription with package details if loaded
        if ($this->relationLoaded('activeSubscription') && $this->activeSubscription) {
            $data['customer']['active_subscription'] = [
                'id' => $this->activeSubscription->id,
                'package_id' => $this->activeSubscription->package_id,
            ];
            
            // Include package details if loaded
            if ($this->activeSubscription->relationLoaded('package') && $this->activeSubscription->package) {
                $package = $this->activeSubscription->package;
                $data['package'] = [
                    'id' => $package->id,
                    'name' => $package->name,
                    'company_name' => $package->company_name,
                    'speed' => $package->speed,
                    'sale_price' => $package->sale_price,
                    'description' => $package->description,
                ];
            } else if ($this->activeSubscription->package_snapshot) {
                // Fallback to snapshot data if package not loaded
                $snapshot = $this->activeSubscription->package_snapshot;
                $data['package'] = [
                    'id' => $snapshot['id'] ?? null,
                    'name' => $snapshot['name'] ?? 'Unknown Package',
                    'company_name' => $snapshot['company_name'] ?? null,
                    'speed' => $snapshot['speed'] ?? null,
                    'sale_price' => $snapshot['sale_price'] ?? 0,
                    'description' => $snapshot['description'] ?? null,
                ];
            }
        } else {
            $data['package'] = null;
        }
        
        // Include inventory sales if loaded
        if ($this->relationLoaded('inventorySales')) {
            $data['customer']['inventory_sales'] = $this->inventorySales->map(function ($sale) {
                return [
                    'id' => $sale->id,
                    'inventory_id' => $sale->inventory_id,
                    'quantity' => $sale->quantity,
                    'unit_price' => $sale->unit_price,
                    'total_price' => $sale->total_price,
                    'inventory' => $sale->relationLoaded('inventory') ? [
                        'id' => $sale->inventory->id,
                        'name' => $sale->inventory->name,
                        'category' => $sale->inventory->category,
                    ] : null,
                ];
            })->toArray();
        }

        return $data;
    }
}

