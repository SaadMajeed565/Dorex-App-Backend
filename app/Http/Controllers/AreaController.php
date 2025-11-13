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
        $areas = Area::with('parent', 'children', 'customers')->get();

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
            'employee'    => new AreaResource($areas), // ✅ No extra query
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Area $area)
    {
        $area->load('parent', 'children'); // eager-load user

        return response()->json([
            'status'  => true,
            'message' => 'Area found successfully',
            'area'    => new AreaResource($area),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AreaRequest $request, Area $area, AreaService $areaService)
    {
        $validated = $request->validated();

        $areas = DB::transaction(function () use ($area, $validated, $areaService) {
            $areas = $areaService->update($area, $validated);
            return $areas;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Area updated successfully',
            'employee'    => new AreaResource($areas), // ✅ No extra query
        ], 201);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Area $area)
    {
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
