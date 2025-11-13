<?php

namespace App\Http\Controllers;

use App\Http\Requests\Subscription\SubscriptionRequest;
use App\Http\Resources\Subscription\SubscriptionResource;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;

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
    public function index(): JsonResponse
    {
        $subscriptions = Subscription::with(['customer', 'package', 'supervisor'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'status' => true,
            'data'   => SubscriptionResource::collection($subscriptions),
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
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ], 201);
    }

    /**
     * Display the specified subscription.
     */
    public function show(Subscription $subscription): JsonResponse
    {
        $subscription->load(['customer', 'package', 'supervisor']);

        return response()->json([
            'status' => true,
            'data'   => new SubscriptionResource($subscription),
        ]);
    }

    /**
     * Update the specified subscription in storage.
     */
    public function update(SubscriptionRequest $request, Subscription $subscription): JsonResponse
    {
        $subscription = $this->subscriptionService->update($subscription, $request->validated());

        return response()->json([
            'status'  => true,
            'message' => 'Subscription updated successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Remove the specified subscription from storage (soft delete).
     */
    public function destroy(Subscription $subscription): JsonResponse
    {
        $subscription->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Subscription deleted successfully.',
        ]);
    }

    /**
     * Activate a subscription.
     */
    public function activate(Subscription $subscription): JsonResponse
    {
        $subscription = $this->subscriptionService->activate($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription activated successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Suspend a subscription.
     */
    public function suspend(Subscription $subscription): JsonResponse
    {
        $subscription = $this->subscriptionService->suspend($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription suspended successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Pause a subscription.
     */
    public function pause(Subscription $subscription): JsonResponse
    {
        $subscription = $this->subscriptionService->pause($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription paused successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Cancel a subscription.
     */
    public function cancel(Subscription $subscription): JsonResponse
    {
        $subscription = $this->subscriptionService->cancel($subscription);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription cancelled successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ]);
    }

    /**
     * Renew a subscription.
     */
    public function renew(Subscription $subscription): JsonResponse
    {
        $endDate = request()->input('end_date');
        $subscription = $this->subscriptionService->renew($subscription, $endDate);

        return response()->json([
            'status'  => true,
            'message' => 'Subscription renewed successfully.',
            'data'    => new SubscriptionResource($subscription->load(['customer', 'package', 'supervisor'])),
        ]);
    }
}
