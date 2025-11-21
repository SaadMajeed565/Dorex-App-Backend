<?php

namespace App\Http\Controllers;

use App\Http\Requests\Area\AreaRequest;
use App\Http\Resources\Area\AreaResource;
use App\Models\Area;
use App\Services\AreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class AreaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $areas = Area::with('parent', 'children')
            ->withCount('customers')
            ->get();

        return response()->json([
            'status'    => true,
            'areas' => AreaResource::collection($areas),
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(AreaRequest $request, AreaService $areaService): JsonResponse
    {
        $validated = $request->validated();

        $areas = DB::transaction(function () use ($validated, $areaService) {
            $areas = $areaService->create($validated);
            return $areas;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Area added successfully',
            'area'    => new AreaResource($areas), // ✅ No extra query
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $area = Area::with('parent', 'children')
            ->withCount('customers')
            ->findOrFail($id);

        return response()->json([
            'status'  => true,
            'message' => 'Area found successfully',
            'area'    => new AreaResource($area),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AreaRequest $request, $id, AreaService $areaService)
    {
        $area = Area::findOrFail($id);
        $validated = $request->validated();

        $updatedArea = DB::transaction(function () use ($area, $validated, $areaService) {
            return $areaService->update($area, $validated);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Area updated successfully',
            'area'    => new AreaResource($updatedArea),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $area = Area::findOrFail($id);
        
        DB::transaction(function () use ($area) {
            $this->deleteAreaRecursively($area);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Area deleted successfully',
        ]);
    }

    private function deleteAreaRecursively(Area $area)
    {
        foreach ($area->children as $child) {
            $this->deleteAreaRecursively($child);
        }

        $area->delete();
    }

}
