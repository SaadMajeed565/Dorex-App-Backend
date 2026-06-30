<?php

namespace App\Http\Controllers;

use App\Http\Requests\Package\PackageRequest;
use App\Http\Resources\Package\PackageResource;
use App\Models\Package;
use App\Services\PackageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $query = Package::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            if (strtolower($status) === 'active') {
                $query->where('is_active', true);
            } elseif (strtolower($status) === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $perPage = $request->get('per_page', 15);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'status'    => true,
            'packages' => PackageResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function store(PackageRequest $request, PackageService $packageService): JsonResponse
    {
        $validated = $request->validated();

        $package = DB::transaction(function () use ($validated, $request, $packageService) {
            $package = $packageService->create($validated, $request);
            return $package;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Package registered successfully',
            'package'    => new PackageResource($package), // ✅ No extra query
        ], 201);
    }

        /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $package = Package::findOrFail($id);
        return response()->json([
            'status'  => true,
            'message' => 'Employee found successfully',
            'package'    => new PackageResource($package),
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(PackageRequest $request, $id, PackageService $packageService): JsonResponse
    {
        $package = Package::findOrFail($id);
        $validated = $request->validated();

        $package = DB::transaction(function () use ($package, $validated, $request, $packageService) {

            // Update user using the service
            $packageService->update($package, $validated, $request);
            return $package;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Employee updated successfully',
            'package'    => new PackageResource($package),
        ]);
    }

    public function destroy($id)
    {
        $package = Package::findOrFail($id);
        DB::transaction(function () use ($package) {

            $package->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Package deleted successfully',
        ]);
    }
}
