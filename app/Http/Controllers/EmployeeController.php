<?php

namespace App\Http\Controllers;

use App\Http\Requests\Employee\RegisterRequest;
use App\Http\Requests\Employee\UpdateRequest;
use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\Payment\PaymentResource;
use App\Models\Employee;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Employee::with(['user.roles', 'user.areaRelation']);

        if ($search = $request->get('search')) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('login_id', 'like', "%{$search}%");
                });
            });
        }

        $perPage = $request->get('per_page', 15);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'status'    => true,
            'employees' => EmployeeResource::collection($paginator->items()),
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

    public function store(RegisterRequest $request, UserService $userService): JsonResponse
    {
        $validated = $request->validated();

        $employee = DB::transaction(function () use ($validated, $request, $userService) {

            $user = $userService->create($validated, $request);
            $user->syncRoles([$validated['designation']]);
            $user->load('roles');

            $employee = $user->employee()->create([
                'designation' => $validated['designation'],
            ]);

            $employee->setRelation('user', $user);

            return $employee;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Employee registered successfully',
            'employee'    => new EmployeeResource($employee), // ✅ No extra query
        ], 201);
    }


    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $employee = Employee::findOrFail($id);
        $employee->load(['user.roles', 'user.areaRelation']); // eager-load user, roles, and area

        return response()->json([
            'status'  => true,
            'message' => 'Employee found successfully',
            'employee'    => new EmployeeResource($employee),
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, $id, UserService $userService): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $validated = $request->validated();

        $employee = DB::transaction(function () use ($employee, $validated, $request, $userService) {

            // Update user using the service
            $userService->update($employee->user, $validated, $request);

            // Update employee details
            if (isset($validated['designation'])) {
                $employee->update([
                    'designation' => $validated['designation'],
                ]);
                $employee->user->syncRoles([$validated['designation']]);
            }

            $employee->load(['user.roles']); // Refresh relationship

            return $employee;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Employee updated successfully',
            'employee'    => new EmployeeResource($employee),
        ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $employee = Employee::findOrFail($id);
        DB::transaction(function () use ($employee) {
            // Soft-delete the related user
            if ($employee->user) {
                $employee->user->delete();
            }

            // Soft-delete the employee
            $employee->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Employee deleted successfully',
        ]);
    }

    // List soft-deleted employees
    public function trashed()
    {
        $employees = Employee::onlyTrashed()->with(['user.roles'])->get();
        return response()->json([
            'status' => true,
            'employees' => EmployeeResource::collection($employees),
        ]);
    }

    // Restore a soft-deleted employee
    public function restore($id)
    {
        $employee = Employee::onlyTrashed()->with(['user.roles'])->findOrFail($id);

        DB::transaction(function () use ($employee) {
            $employee->restore(); // restore employee
            $employee->user()->withTrashed()->restore(); // restore related user
        });

        return response()->json([
            'status' => true,
            'message' => 'Employee restored successfully',
            'employee' => new EmployeeResource($employee),
        ]);
    }

    // Permanently delete soft-deleted employee
    public function forceDelete($id)
    {
        $employee = Employee::onlyTrashed()->with(['user.roles'])->findOrFail($id);

        DB::transaction(function () use ($employee) {
            $employee->user()->withTrashed()->forceDelete(); // delete user
            $employee->forceDelete(); // delete employee
        });

        return response()->json([
            'status' => true,
            'message' => 'Employee permanently deleted',
        ]);
    }

    /**
     * Get account summary for an employee (collector).
     * Shows total collections, today's collections, this month's collections, etc.
     */
    public function accountSummary($id): JsonResponse
    {
        $employee = Employee::with('user')->findOrFail($id);

        $totalCollections = $employee->total_collections;
        $totalCollectionsCount = $employee->total_collections_count;
        $todayCollections = $employee->today_collections;
        $currentMonthCollections = $employee->current_month_collections;

        // Get collections for last 7 days
        $last7DaysStart = now()->subDays(7)->startOfDay();
        $last7DaysEnd = now()->endOfDay();
        $last7DaysCollections = $employee->getTotalCollectionsForDateRange($last7DaysStart, $last7DaysEnd);

        // Get collections for last 30 days
        $last30DaysStart = now()->subDays(30)->startOfDay();
        $last30DaysEnd = now()->endOfDay();
        $last30DaysCollections = $employee->getTotalCollectionsForDateRange($last30DaysStart, $last30DaysEnd);

        return response()->json([
            'status' => true,
            'data' => [
                'employee_id' => $employee->id,
                'employee_name' => $employee->user->name ?? 'N/A',
                'employee_email' => $employee->user->email ?? 'N/A',
                'designation' => $employee->designation,
                'total_collections' => (float) $totalCollections,
                'total_collections_count' => $totalCollectionsCount,
                'today_collections' => (float) $todayCollections,
                'current_month_collections' => (float) $currentMonthCollections,
                'last_7_days_collections' => (float) $last7DaysCollections,
                'last_30_days_collections' => (float) $last30DaysCollections,
            ],
        ]);
    }

    /**
     * Get all collections (payments) made by an employee.
     */
    public function collections($id, Request $request): JsonResponse
    {
        $employee = Employee::findOrFail($id);

        $payments = $employee->payments()
            ->with(['customer.user', 'subscription.package'])
            ->latest('pay_date')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'status' => true,
            'data' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    /**
     * Get collections by date range for an employee.
     */
    public function collectionsByDateRange($id, Request $request): JsonResponse
    {
        $employee = Employee::findOrFail($id);

        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $payments = $employee->payments()
            ->whereBetween('pay_date', [$startDate, $endDate])
            ->with(['customer.user', 'subscription.package'])
            ->latest('pay_date')
            ->paginate($request->get('per_page', 20));

        $totalAmount = $employee->getTotalCollectionsForDateRange($startDate, $endDate);

        return response()->json([
            'status' => true,
            'data' => PaymentResource::collection($payments),
            'summary' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_amount' => (float) $totalAmount,
                'count' => $payments->total(),
            ],
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }
}
