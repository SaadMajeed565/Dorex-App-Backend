<?php

namespace App\Http\Controllers;

use App\Http\Requests\Area\AreaRequest;
use App\Http\Resources\Area\AreaResource;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\User;
use App\Services\AreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class AreaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Area::with('parent', 'children')
            ->withCount(['customers', 'employees']);

        if ($search = $request->get('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $perPage = $request->get('per_page', 15);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'status'    => true,
            'areas' => AreaResource::collection($paginator->items()),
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
            ->withCount(['customers', 'employees'])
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
     * Get area delete info: count of users (via customers + employees) in this area and all descendant areas.
     */
    public function deleteInfo($id): JsonResponse
    {
        $area = Area::findOrFail($id);
        $areaIds = $this->getAreaAndDescendantIds($area);
        $usersCount = $this->countUsersInAreasViaCustomersAndEmployees($areaIds);

        return response()->json([
            'status' => true,
            'users_count_including_children' => $usersCount,
            'area_ids' => $areaIds,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     * Query params: delete_users=1 to soft-delete all users in this area (and descendants), force=1 to clear area from users and delete area.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $area = Area::with('children')->findOrFail($id);
        $deleteUsers = $request->boolean('delete_users');
        $force = $request->boolean('force');

        $areaIds = $this->getAreaAndDescendantIds($area);
        $usersCount = $this->countUsersInAreasViaCustomersAndEmployees($areaIds);

        if ($usersCount > 0 && !$deleteUsers && !$force) {
            return response()->json([
                'status' => false,
                'message' => 'This area (or its subareas) has users. Please reassign them to another area first, or choose "Delete all users in this area" or "Force delete area (clear area from users)".',
                'users_count' => $usersCount,
            ], 422);
        }

        DB::transaction(function () use ($area, $deleteUsers, $force) {
            $this->deleteAreaRecursively($area, $deleteUsers, $force);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Area deleted successfully',
        ]);
    }

    /**
     * Get this area ID and all descendant area IDs.
     */
    private function getAreaAndDescendantIds(Area $area): array
    {
        $ids = [$area->id];
        $current = [$area->id];
        do {
            $next = Area::whereIn('parent_area_id', $current)->pluck('id')->all();
            if (empty($next)) {
                break;
            }
            $ids = array_merge($ids, $next);
            $current = $next;
        } while (true);
        return $ids;
    }

    /**
     * Count distinct users in given area IDs via customers and employees (not direct User relation).
     */
    private function countUsersInAreasViaCustomersAndEmployees(array $areaIds): int
    {
        $customerUserIds = Customer::whereHas('user', fn ($q) => $q->whereIn('area', $areaIds))->pluck('user_id');
        $employeeUserIds = Employee::whereHas('user', fn ($q) => $q->whereIn('area', $areaIds))->pluck('user_id');
        return $customerUserIds->merge($employeeUserIds)->unique()->count();
    }

    private function deleteAreaRecursively(Area $area, bool $deleteUsers, bool $force): void
    {
        $area->load('children');
        foreach ($area->children as $child) {
            $this->deleteAreaRecursively($child, $deleteUsers, $force);
        }

        $userIds = $area->customers()->pluck('user_id')->merge($area->employees()->pluck('user_id'))->unique();

        if ($force) {
            User::whereIn('id', $userIds)->update(['area' => null]);
        } elseif ($deleteUsers) {
            foreach ($userIds as $userId) {
                $user = User::find($userId);
                if ($user) {
                    $user->customer?->delete();
                    $user->employee?->delete();
                    $user->delete();
                }
            }
        }

        $area->delete();
    }

}
