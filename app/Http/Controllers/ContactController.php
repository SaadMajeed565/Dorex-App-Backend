<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    /**
     * Get all contacts (customers and employees) with filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $type = $request->get('type', 'all'); // 'all', 'customers', 'employees'
        $search = $request->get('search');

        $contacts = collect();

        if ($type === 'all' || $type === 'customers') {
            $customers = Customer::with('user')
                ->when($search, function ($query) use ($search) {
                    $query->whereHas('user', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->get()
                ->map(function ($customer) {
                    return [
                        'id' => $customer->id,
                        'type' => 'customer',
                        'name' => $customer->user->name ?? 'Unknown',
                        'email' => $customer->user->email ?? null,
                        'phone' => $customer->user->phone ?? null,
                        'alternative_phone' => $customer->user->alternative_phone ?? null,
                        'address' => $customer->user->address ?? null,
                        'area' => $customer->user->area ?? null,
                        'status' => $customer->user->status ?? 'active',
                        'created_at' => $customer->created_at?->toISOString(),
                    ];
                });

            $contacts = $contacts->merge($customers);
        }

        if ($type === 'all' || $type === 'employees') {
            $employees = Employee::with('user')
                ->when($search, function ($query) use ($search) {
                    $query->whereHas('user', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->get()
                ->map(function ($employee) {
                    return [
                        'id' => $employee->id,
                        'type' => 'employee',
                        'name' => $employee->user->name ?? 'Unknown',
                        'email' => $employee->user->email ?? null,
                        'phone' => $employee->user->phone ?? null,
                        'alternative_phone' => $employee->user->alternative_phone ?? null,
                        'address' => $employee->user->address ?? null,
                        'area' => $employee->user->area ?? null,
                        'designation' => $employee->designation ?? null,
                        'status' => $employee->user->status ?? 'active',
                        'created_at' => $employee->created_at?->toISOString(),
                    ];
                });

            $contacts = $contacts->merge($employees);
        }

        // Sort by name
        $contacts = $contacts->sortBy('name')->values();

        // Paginate manually
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 20);
        $total = $contacts->count();
        $items = $contacts->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'status' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * Get contact details by ID and type.
     */
    public function show(Request $request, $id): JsonResponse
    {
        $type = $request->get('type'); // 'customer' or 'employee'

        if ($type === 'customer') {
            $customer = Customer::with('user', 'subscriptions', 'payments')->findOrFail($id);
            $contact = [
                'id' => $customer->id,
                'type' => 'customer',
                'name' => $customer->user->name ?? 'Unknown',
                'email' => $customer->user->email ?? null,
                'phone' => $customer->user->phone ?? null,
                'alternative_phone' => $customer->user->alternative_phone ?? null,
                'address' => $customer->user->address ?? null,
                'area' => $customer->user->area ?? null,
                'status' => $customer->user->status ?? 'active',
                'subscriptions_count' => $customer->subscriptions->count(),
                'payments_count' => $customer->payments->count(),
                'created_at' => $customer->created_at?->toISOString(),
            ];
        } elseif ($type === 'employee') {
            $employee = Employee::with('user')->findOrFail($id);
            $contact = [
                'id' => $employee->id,
                'type' => 'employee',
                'name' => $employee->user->name ?? 'Unknown',
                'email' => $employee->user->email ?? null,
                'phone' => $employee->user->phone ?? null,
                'alternative_phone' => $employee->user->alternative_phone ?? null,
                'address' => $employee->user->address ?? null,
                'area' => $employee->user->area ?? null,
                'designation' => $employee->designation ?? null,
                'status' => $employee->user->status ?? 'active',
                'created_at' => $employee->created_at?->toISOString(),
            ];
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Type parameter is required (customer or employee)',
            ], 400);
        }

        return response()->json([
            'status' => true,
            'data' => $contact,
        ]);
    }
}
