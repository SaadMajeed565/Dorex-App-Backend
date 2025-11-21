<?php

namespace App\Http\Controllers;

use App\Http\Requests\Employee\RegisterRequest;
use App\Http\Requests\Employee\UpdateRequest;
use App\Http\Resources\Employee\EmployeeResource;
use App\Models\Employee;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Example: return all employees with user relation and area
        $employees = Employee::with(['user.roles', 'user.areaRelation'])->get();

        return response()->json([
            'status'    => true,
            'employees' => EmployeeResource::collection($employees),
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
}
