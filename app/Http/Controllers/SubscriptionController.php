<?php

namespace App\Http\Controllers;

use App\Http\Requests\Subscription\SubscriptionRequest;
use App\Http\Resources\Subscription\SubscriptionResource;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    protected SubscriptionService $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Display a listing of all subscriptions.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $subscriptions = Subscription::with(['customer.user', 'package', 'supervisor'])
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'status' => true,
            'data'   => SubscriptionResource::collection($subscriptions),
            'pagination' => [
                'current_page' => $subscriptions->currentPage(),
                'last_page'    => $subscriptions->lastPage(),
                'per_page'     => $subscriptions->perPage(),
                'total'        => $subscriptions->total(),
                'from'         => $subscriptions->firstItem(),
                'to'           => $subscriptions->lastItem(),
            ],
        ]);
    }

    /**
     * Store a newly created subscription in storage.
     */
    public function store(SubscriptionRequest $request): JsonResponse
    {
        $subscription = $this->subscriptionService->create($request->validated());

        return response()->json([
            'status'  => true,
            'message' => 'Subscription created successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ], 201);
    }

    /**
     * Display the specified subscription.
     */
    public function show($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription->load(['customer.user', 'package', 'supervisor']);

        return response()->json([
            'status' => true,
            'data'   => new SubscriptionResource($subscription),
        ]);
    }

    /**
     * Update the specified subscription in storage.
     */
    public function update(SubscriptionRequest $request, $id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription = $this->subscriptionService->update($subscription, $request->validated());

        return response()->json([
            'status'  => true,
            'message' => 'Subscription updated successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Remove the specified subscription from storage (soft delete).
     */
    public function destroy($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Subscription deleted successfully.',
        ]);
    }

    /**
     * Activate a subscription.
     */
    public function activate($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription = $this->subscriptionService->activate($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription activated successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Suspend a subscription.
     */
    public function suspend($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription = $this->subscriptionService->suspend($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription suspended successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Pause a subscription.
     */
    public function pause($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription = $this->subscriptionService->pause($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription paused successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Cancel a subscription.
     */
    public function cancel($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription = $this->subscriptionService->cancel($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription cancelled successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Renew a subscription.
     */
    public function renew($id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $endDate = request()->input('end_date');
        $subscription = $this->subscriptionService->renew($subscription, $endDate);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription renewed successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer.user', 'package', 'supervisor'])),
        ]);
    }
}
