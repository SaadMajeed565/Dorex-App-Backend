<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Inventory Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Inventory extends Model
{
    use SoftDeletes;

    protected $table = 'inventory';

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'category',
        'location',
        'quantity',
        'min_stock',
        'max_stock',
        'unit_price',
        'status',
        'supplier',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'min_stock' => 'integer',
        'max_stock' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    /**
     * Scope: Filter by category
     */
    public function scopeCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope: Filter by status
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope: Filter by location
     */
    public function scopeLocation($query, $location)
    {
        return $query->where('location', $location);
    }

    /**
     * Scope: Low stock items (quantity <= min_stock)
     */
    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'min_stock')
            ->where('quantity', '>', 0);
    }

    /**
     * Scope: Out of stock items (quantity = 0)
     */
    public function scopeOutOfStock($query)
    {
        return $query->where('quantity', 0);
    }

    /**
     * Accessor: Check if item is low stock
     */
    public function getIsLowStockAttribute(): bool
    {
        return $this->min_stock !== null && $this->quantity <= $this->min_stock && $this->quantity > 0;
    }

    /**
     * Accessor: Check if item is out of stock
     */
    public function getIsOutOfStockAttribute(): bool
    {
        return $this->quantity === 0;
    }

    /**
     * Automatically update status based on quantity and min_stock
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($inventory) {
            // Auto-update status based on quantity
            if ($inventory->quantity <= 0) {
                $inventory->status = 'Out of Stock';
            } elseif ($inventory->min_stock !== null && $inventory->quantity <= $inventory->min_stock) {
                $inventory->status = 'Low Stock';
            } else {
                $inventory->status = 'In Stock';
            }
        });
    }
}











