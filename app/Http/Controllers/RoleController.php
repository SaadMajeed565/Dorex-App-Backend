<?php

namespace App\Http\Controllers;

use App\Http\Requests\Role\RoleRequest;
use App\Http\Resources\Role\RoleResource;
use Spatie\Permission\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    protected RoleService $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    /**
     * Display a listing of roles.
     */
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'roles' => RoleResource::collection($roles),
        ]);
    }

    /**
     * Store a newly created role.
     */
    public function store(RoleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $role = DB::transaction(function () use ($validated) {
            return $this->roleService->create($validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Role created successfully',
            'role' => new RoleResource($role),
        ], 201);
    }

    /**
     * Display the specified role.
     */
    public function show($id): JsonResponse
    {
        $role = Role::findOrFail($id);
        $role->load('permissions');

        return response()->json([
            'status' => true,
            'message' => 'Role retrieved successfully',
            'role' => new RoleResource($role),
        ]);
    }

    /**
     * Update the specified role.
     */
    public function update(RoleRequest $request, $id): JsonResponse
    {
        $role = Role::findOrFail($id);
        $validated = $request->validated();

        $role = DB::transaction(function () use ($role, $validated) {
            return $this->roleService->update($role, $validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Role updated successfully',
            'role' => new RoleResource($role),
        ]);
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy($id): JsonResponse
    {
        $role = Role::findOrFail($id);
        DB::transaction(function () use ($role) {
            $this->roleService->delete($role);
        });

        return response()->json([
            'status' => true,
            'message' => 'Role deleted successfully',
        ]);
    }
}
