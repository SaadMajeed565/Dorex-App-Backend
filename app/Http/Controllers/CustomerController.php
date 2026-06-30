<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\RegisterRequest;
use App\Http\Requests\Customer\UpdateRequest;
use App\Http\Resources\Customer\CustomerResource;
use App\Models\Area;
use App\Models\Customer;
use App\Models\User;
use App\Models\CustomerInventorySale;
use App\Models\Inventory;
use App\Services\UserService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Customer::with([
            'user.areaRelation',
            'activeSubscription.package'
        ]);

        // Search filter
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

        // Status filter
        if ($status = $request->get('status')) {
            $query->whereHas('user', function ($q) use ($status) {
                $q->where('status', strtolower($status));
            });
        }

        // Area filter
        if ($area = $request->get('area')) {
            $query->whereHas('user.areaRelation', function ($q) use ($area) {
                $q->where('name', $area);
            });
        }

        $perPage = $request->get('per_page', 15);
        $paginator = $query->paginate($perPage);

        // Stats for the current filter scope
        $statsQuery = Customer::query();
        if ($status = $request->get('status')) {
            $statsQuery->whereHas('user', fn($q) => $q->where('status', strtolower($status)));
        }
        if ($area = $request->get('area')) {
            $statsQuery->whereHas('user.areaRelation', fn($q) => $q->where('name', $area));
        }
        // Count distinct users for stats
        $allUserIds = (clone $statsQuery)->pluck('user_id');
        $activeCount = User::whereIn('id', $allUserIds)->where('status', 'active')->count();
        $suspendedCount = User::whereIn('id', $allUserIds)->where('status', 'suspended')->count();

        return response()->json([
            'status'    => true,
            'customers' => CustomerResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
            'stats' => [
                'total'     => $paginator->total(),
                'active'    => $activeCount,
                'suspended' => $suspendedCount,
            ],
            'areas' => Area::has('customers')->pluck('name'),
        ]);
    }

    /**
     * Lightweight list for dropdown selectors — returns all customers with minimal fields.
     */
    public function list(): JsonResponse
    {
        $customers = Customer::with('user')->get()->map(function ($customer) {
            return [
                'id'    => $customer->id,
                'name'  => $customer->user?->name ?? "Customer #{$customer->id}",
                'email' => $customer->user?->email,
                'phone' => $customer->user?->phone,
                'area'  => $customer->user?->areaRelation?->name,
            ];
        });

        return response()->json([
            'status'    => true,
            'customers' => $customers,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */

    /**
     * Resolve area input to an area ID: use existing ID if numeric and exists, otherwise firstOrCreate by name.
     */
    private function resolveAreaId(mixed $area): ?int
    {
        if ($area === null || $area === '') {
            return null;
        }
        $area = is_string($area) ? trim($area) : $area;
        if (is_numeric($area)) {
            $id = (int) $area;
            return Area::whereKey($id)->exists() ? $id : null;
        }
        $model = Area::firstOrCreate(
            ['name' => $area],
            ['name' => $area]
        );
        return $model->id;
    }

    public function store(RegisterRequest $request, UserService $userService, SubscriptionService $subscriptionService): JsonResponse
    {
        $validated = $request->validated();
        if (array_key_exists('area', $validated)) {
            $validated['area'] = $this->resolveAreaId($validated['area']);
        }

        $user = DB::transaction(function () use ($validated, $request, $userService, $subscriptionService) {

            $user = $userService->create($validated, $request);

            $customer = $user->customer()->create([
                'username'        => $validated['username'] ?? null,
                'fee_amount'      => $validated['fee_amount'],
                'payment_date'    => $validated['payment_date'],
                'panel_id'        => $validated['panel_id'],
                'panel_password'  => $validated['panel_password'],
            ]);

            // Create subscription if package_id is provided
            if (isset($validated['package_id']) && $validated['package_id']) {
                $subscriptionService->create([
                    'customer_id' => $customer->id,
                    'package_id' => $validated['package_id'],
                    'start_date' => now()->toDateString(),
                    'status' => 'active',
                ]);
            }

            // Create inventory sales if inventory_items are provided
            if (isset($validated['inventory_items']) && is_array($validated['inventory_items'])) {
                foreach ($validated['inventory_items'] as $item) {
                    $inventory = Inventory::find($item['inventory_id']);
                    if ($inventory) {
                        // Check if enough quantity is available
                        if ($inventory->quantity < $item['quantity']) {
                            throw new \Exception("Insufficient quantity for {$inventory->name}. Available: {$inventory->quantity}, Requested: {$item['quantity']}");
                        }

                        // Create sale record
                        CustomerInventorySale::create([
                            'customer_id' => $customer->id,
                            'inventory_id' => $item['inventory_id'],
                            'quantity' => $item['quantity'],
                            'unit_price' => $item['unit_price'],
                            'total_price' => $item['quantity'] * $item['unit_price'],
                        ]);

                        // Update inventory quantity
                        $inventory->decrement('quantity', $item['quantity']);
                    }
                }
            }

            $user->setRelation('customer', $customer);
            return $user;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Customer registered successfully',
            'user'    => new CustomerResource($user), // No extra query here
        ], 201);
    }


    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->load([
            'user.areaRelation',
            'activeSubscription.package',
            'inventorySales.inventory'
        ]); // eager-load user, area, active subscription, and inventory sales

        return response()->json([
            'status'  => true,
            'message' => 'Customer found successfully',
            'customer'    => new CustomerResource($customer),
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, Customer $customer)
    // {
    //     //
    // }

    public function update(UpdateRequest $request, $id, UserService $userService, SubscriptionService $subscriptionService): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validated();
        if (array_key_exists('area', $validated)) {
            $validated['area'] = $this->resolveAreaId($validated['area']);
        }

        $customer = DB::transaction(function () use ($customer, $validated, $request, $userService, $subscriptionService) {

            // Update user using the service
            $userService->update($customer->user, $validated, $request);

            // Update customer details
            $customerUpdates = [];
            if (isset($validated['username'])) {
                $customerUpdates['username'] = $validated['username'];
            }
            if (isset($validated['fee_amount'])) {
                $customerUpdates['fee_amount'] = $validated['fee_amount'];
            }
            if (isset($validated['payment_date'])) {
                $customerUpdates['payment_date'] = $validated['payment_date'];
            }
            if (isset($validated['panel_id'])) {
                $customerUpdates['panel_id'] = $validated['panel_id'];
            }
            if (isset($validated['panel_password'])) {
                $customerUpdates['panel_password'] = $validated['panel_password'];
            }
            if (!empty($customerUpdates)) {
                $customer->update($customerUpdates);
            }

            // Handle package update - update or create subscription
            if (isset($validated['package_id'])) {
                $activeSubscription = $customer->activeSubscription;
                
                if ($validated['package_id']) {
                    // Package is selected
                    if ($activeSubscription) {
                        // Update existing subscription
                        if ($activeSubscription->package_id != $validated['package_id']) {
                            $subscriptionService->update($activeSubscription, [
                                'package_id' => $validated['package_id'],
                                'customer_id' => $customer->id,
                            ]);
                        }
                    } else {
                        // Create new subscription
                        $subscriptionService->create([
                            'customer_id' => $customer->id,
                            'package_id' => $validated['package_id'],
                            'start_date' => now()->toDateString(),
                            'status' => 'active',
                        ]);
                    }
                } else if ($activeSubscription) {
                    // Package removed - cancel subscription
                    $subscriptionService->cancel($activeSubscription);
                }
            }

            // Handle inventory items - replace all existing sales
            if (isset($validated['inventory_items'])) {
                // Restore quantities from existing sales before deleting
                $existingSales = $customer->inventorySales()->with('inventory')->get();
                foreach ($existingSales as $sale) {
                    if ($sale->inventory) {
                        $sale->inventory->increment('quantity', $sale->quantity);
                    }
                }
                
                // Delete existing inventory sales
                $customer->inventorySales()->delete();
                
                // Create new inventory sales
                if (is_array($validated['inventory_items']) && count($validated['inventory_items']) > 0) {
                    foreach ($validated['inventory_items'] as $item) {
                        $inventory = Inventory::find($item['inventory_id']);
                        if ($inventory) {
                            // Check if enough quantity is available
                            if ($inventory->quantity < $item['quantity']) {
                                throw new \Exception("Insufficient quantity for {$inventory->name}. Available: {$inventory->quantity}, Requested: {$item['quantity']}");
                            }

                            // Create sale record
                            CustomerInventorySale::create([
                                'customer_id' => $customer->id,
                                'inventory_id' => $item['inventory_id'],
                                'quantity' => $item['quantity'],
                                'unit_price' => $item['unit_price'],
                                'total_price' => $item['quantity'] * $item['unit_price'],
                            ]);

                            // Update inventory quantity
                            $inventory->decrement('quantity', $item['quantity']);
                        }
                    }
                }
            }

            $customer->load('user'); // Refresh relationship

            return $customer;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Customer updated successfully',
            'customer'    => new CustomerResource($customer),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        DB::transaction(function () use ($customer) {
            // Soft delete the associated user
            $customer->user->delete();

            // Soft delete the customer
            $customer->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Customer deleted successfully',
        ]);
    }

    /**
     * Get customer balance and financial summary.
     */
    public function balance($id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->load(['payments', 'subscriptions.package']);

        $totalPayments = $customer->payments()->where('status', 'paid')->sum('amount');
        $activeSubscriptions = $customer->subscriptions()
            ->where('status', 'active')
            ->get();
        
        $monthlySubscriptionCost = $activeSubscriptions->sum(function ($subscription) {
            return $subscription->package_snapshot['sale_price'] ?? $subscription->package->sale_price ?? 0;
        });

        $outstandingBalance = $customer->outstanding_balance;

        return response()->json([
            'status' => true,
            'data' => [
                'customer_id' => $customer->id,
                'total_payments' => (float) $totalPayments,
                'monthly_subscription_cost' => (float) $monthlySubscriptionCost,
                'outstanding_balance' => (float) $outstandingBalance,
                'active_subscriptions_count' => $activeSubscriptions->count(),
            ],
        ]);
    }

    /**
     * Get customer payment history.
     */
    public function paymentHistory($id, Request $request): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $payments = $customer->payments()
            ->with(['employee.user', 'subscription'])
            ->latest()
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'status' => true,
            'data' => $payments,
        ]);
    }

    /**
     * Get customer subscription history.
     */
    public function subscriptionHistory($id, Request $request): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $subscriptions = $customer->subscriptions()
            ->with(['package', 'supervisor', 'payments'])
            ->latest()
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'status' => true,
            'data' => $subscriptions,
        ]);
    }
}
