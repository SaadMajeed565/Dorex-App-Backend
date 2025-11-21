<?php

namespace App\Http\Controllers;

use App\Http\Requests\Equipment\EquipmentRequest;
use App\Http\Resources\Equipment\EquipmentResource;
use App\Models\Equipment;
use App\Services\EquipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EquipmentController extends Controller
{
    /**
     * Display a listing of all equipment.
     */
    public function index(): JsonResponse
    {
        $equipments = Equipment::all();

        return response()->json([
            'status'     => true,
            'equipments' => EquipmentResource::collection($equipments),
        ]);
    }

    /**
     * Store a newly created equipment in storage.
     */
    public function store(EquipmentRequest $request, EquipmentService $equipmentService): JsonResponse
    {
        $validated = $request->validated();

        $equipment = DB::transaction(function () use ($validated, $request, $equipmentService) {
            return $equipmentService->create($validated, $request);
        });

        return response()->json([
            'status'    => true,
            'message'   => 'Equipment registered successfully',
            'equipment' => new EquipmentResource($equipment),
        ], 201);
    }

    /**
     * Display the specified equipment.
     */
    public function show($id): JsonResponse
    {
        $equipment = Equipment::findOrFail($id);
        return response()->json([
            'status'    => true,
            'message'   => 'Equipment found successfully',
            'equipment' => new EquipmentResource($equipment),
        ]);
    }

    /**
     * Update the specified equipment in storage.
     */
    public function update(EquipmentRequest $request, $id, EquipmentService $equipmentService): JsonResponse
    {
        $equipment = Equipment::findOrFail($id);
        $validated = $request->validated();

        DB::transaction(function () use ($equipment, $validated, $request, $equipmentService) {
            $equipmentService->update($equipment, $validated, $request);
        });

        return response()->json([
            'status'    => true,
            'message'   => 'Equipment updated successfully',
            'equipment' => new EquipmentResource($equipment),
        ]);
    }

    /**
     * Remove the specified equipment from storage.
     */
    public function destroy($id): JsonResponse
    {
        $equipment = Equipment::findOrFail($id);
        DB::transaction(function () use ($equipment) {
            $equipment->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Equipment deleted successfully',
        ]);
    }
}
