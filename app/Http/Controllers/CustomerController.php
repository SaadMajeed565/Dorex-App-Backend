<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\RegisterRequest;
use App\Http\Requests\Customer\UpdateRequest;
use App\Http\Resources\Customer\CustomerResource;
use App\Models\Customer;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Example: return all customers with user relation and area
        $customers = Customer::with(['user.areaRelation'])->get();

        return response()->json([
            'status'    => true,
            'customers' => CustomerResource::collection($customers),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(RegisterRequest $request, UserService $userService): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request, $userService) {

            $user = $userService->create($validated, $request);

            $customer = $user->customer()->create([
                'fee_amount'      => $validated['fee_amount'],
                'payment_date'    => $validated['payment_date'],
                'panel_id'        => $validated['panel_id'],
                'panel_password'  => $validated['panel_password'],
            ]);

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
        $customer->load(['user.areaRelation']); // eager-load user and area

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

    public function update(UpdateRequest $request, $id, UserService $userService): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validated();

        $customer = DB::transaction(function () use ($customer, $validated, $request, $userService) {

            // Update user using the service
            $userService->update($customer->user, $validated, $request);

            // Update customer details
            if (isset($validated['designation'])) {
                $customer->update([
                    'designation' => $validated['designation'],
                ]);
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

        $totalPayments = $customer->payments()->sum('amount');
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
