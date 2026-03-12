<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\InventoryRequest;
use App\Http\Resources\Inventory\InventoryResource;
use App\Models\Inventory;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /**
     * Display a listing of all inventory items.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Inventory::query();

        // Filter by category
        if ($request->has('category') && $request->category !== 'All') {
            $query->where('category', $request->category);
        }

        // Filter by status
        if ($request->has('status') && $request->status !== 'All') {
            $query->where('status', $request->status);
        }

        // Filter by location
        if ($request->has('location') && $request->location !== 'All') {
            $query->where('location', $request->location);
        }

        // Search by name, SKU, or barcode
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Filter low stock items
        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }

        // Filter out of stock items
        if ($request->boolean('out_of_stock')) {
            $query->outOfStock();
        }

        $inventory = $query->latest()->get();

        return response()->json([
            'status'    => true,
            'inventory' => InventoryResource::collection($inventory),
        ]);
    }

    /**
     * Store a newly created inventory item in storage.
     */
    public function store(InventoryRequest $request, InventoryService $inventoryService): JsonResponse
    {
        $validated = $request->validated();

        $inventory = DB::transaction(function () use ($validated, $inventoryService) {
            return $inventoryService->create($validated);
        });

        return response()->json([
            'status'    => true,
            'message'   => 'Inventory item created successfully',
            'inventory' => new InventoryResource($inventory),
        ], 201);
    }

    /**
     * Display the specified inventory item.
     */
    public function show($id): JsonResponse
    {
        $inventory = Inventory::findOrFail($id);
        
        return response()->json([
            'status'    => true,
            'message'   => 'Inventory item found successfully',
            'inventory' => new InventoryResource($inventory),
        ]);
    }

    /**
     * Update the specified inventory item in storage.
     */
    public function update(InventoryRequest $request, $id, InventoryService $inventoryService): JsonResponse
    {
        $inventory = Inventory::findOrFail($id);
        $validated = $request->validated();

        DB::transaction(function () use ($inventory, $validated, $inventoryService) {
            $inventoryService->update($inventory, $validated);
        });

        return response()->json([
            'status'    => true,
            'message'   => 'Inventory item updated successfully',
            'inventory' => new InventoryResource($inventory->fresh()),
        ]);
    }

    /**
     * Remove the specified inventory item from storage.
     */
    public function destroy($id): JsonResponse
    {
        $inventory = Inventory::findOrFail($id);
        
        DB::transaction(function () use ($inventory) {
            $inventory->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Inventory item deleted successfully',
        ]);
    }

    /**
     * Get inventory statistics.
     */
    public function statistics(): JsonResponse
    {
        $totalItems = Inventory::count();
        $inStock = Inventory::where('status', 'In Stock')->count();
        $lowStock = Inventory::where('status', 'Low Stock')->count();
        $outOfStock = Inventory::where('status', 'Out of Stock')->count();
        $totalValue = Inventory::sum(DB::raw('quantity * COALESCE(unit_price, 0)'));

        return response()->json([
            'status' => true,
            'data'   => [
                'total_items'   => $totalItems,
                'in_stock'      => $inStock,
                'low_stock'     => $lowStock,
                'out_of_stock'  => $outOfStock,
                'total_value'    => (float) $totalValue,
            ],
        ]);
    }
}











