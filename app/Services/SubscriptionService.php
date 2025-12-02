<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\Package;

class SubscriptionService
{
    /**
     * Create a new subscription record.
     * If the new subscription is active, deactivates all previous active subscriptions for the same customer.
     */
    public function create(array $data): Subscription
    {
        $status = $data['status'] ?? 'active';

        // If creating an active subscription, deactivate all previous active subscriptions for this customer
        if ($status === 'active') {
            $this->deactivateOtherActiveSubscriptions($data['customer_id']);
        }

        // Optionally capture package snapshot at creation
        $package = Package::find($data['package_id']);
        $snapshot = $package ? $package->only([
            'id',
            'company_name',
            'name',
            'description',
            'speed',
            'purchase_price',
            'sale_price',
        ]) : null;

        return Subscription::create([
            'customer_id'      => $data['customer_id'],
            'package_id'       => $data['package_id'],
            'supervisor_id'    => $data['supervisor_id'] ?? null,
            'start_date'       => $data['start_date'],
            'end_date'         => $data['end_date'] ?? null,
            'status'           => $status,
            'package_snapshot' => $snapshot,
        ]);
    }

    /**
     * Update an existing subscription record.
     * If status is being changed to 'active', deactivates all other active subscriptions for the same customer.
     */
    public function update(Subscription $subscription, array $data): Subscription
    {
        $customerId = $data['customer_id'] ?? $subscription->customer_id;
        $newStatus = $data['status'] ?? $subscription->status;
        $wasActive = $subscription->status === 'active';
        $willBeActive = $newStatus === 'active';
        $customerChanged = isset($data['customer_id']) && $data['customer_id'] != $subscription->customer_id;

        // If status is being changed to 'active', deactivate other active subscriptions
        // Also handle if customer is being changed and new status is active
        if ($willBeActive && (!$wasActive || $customerChanged)) {
            $this->deactivateOtherActiveSubscriptions($customerId, $subscription->id);
        }

        // If customer changed and old customer had this as active, we don't need to do anything
        // as the new customer's active subscriptions will be handled above

        // Optionally refresh package snapshot if package_id changed
        if (isset($data['package_id']) && $data['package_id'] != $subscription->package_id) {
            $package = Package::find($data['package_id']);
            $data['package_snapshot'] = $package ? $package->only([
                'id',
                'company_name',
                'name',
                'description',
                'speed',
                'purchase_price',
                'sale_price',
            ]) : null;
        }

        $subscription->fill([
            'customer_id'      => $customerId,
            'package_id'       => $data['package_id'] ?? $subscription->package_id,
            'supervisor_id'    => $data['supervisor_id'] ?? $subscription->supervisor_id,
            'start_date'       => $data['start_date'] ?? $subscription->start_date,
            'end_date'         => $data['end_date'] ?? $subscription->end_date,
            'status'           => $newStatus,
            'package_snapshot' => $data['package_snapshot'] ?? $subscription->package_snapshot,
        ])->save();

        return $subscription;
    }

    /**
     * Toggle subscription status between 'active' and 'paused'.
     * If toggling to 'active', deactivates all other active subscriptions for the same customer.
     */
    public function toggleStatus(Subscription $subscription): Subscription
    {
        $wasActive = $subscription->status === 'active';
        $subscription->status = $wasActive ? 'paused' : 'active';

        // If toggling to active, deactivate other active subscriptions
        if (!$wasActive && $subscription->status === 'active') {
            $this->deactivateOtherActiveSubscriptions($subscription->customer_id, $subscription->id);
        }

        $subscription->save();

        return $subscription;
    }

    /**
     * Mark subscription as cancelled or expired.
     */
    public function markAs(Subscription $subscription, string $status): Subscription
    {
        $allowed = ['cancelled', 'expired'];

        if (in_array($status, $allowed, true)) {
            $subscription->status = $status;
            $subscription->save();
        }

        return $subscription;
    }

    /**
     * Activate a subscription.
     * Deactivates all other active subscriptions for the same customer.
     */
    public function activate(Subscription $subscription): Subscription
    {
        // Deactivate other active subscriptions for this customer (excluding the current one)
        $this->deactivateOtherActiveSubscriptions($subscription->customer_id, $subscription->id);

        $subscription->status = 'active';
        $subscription->save();

        return $subscription;
    }

    /**
     * Suspend a subscription.
     */
    public function suspend(Subscription $subscription): Subscription
    {
        $subscription->status = 'paused';
        $subscription->save();

        return $subscription;
    }

    /**
     * Pause a subscription.
     */
    public function pause(Subscription $subscription): Subscription
    {
        $subscription->status = 'paused';
        $subscription->save();

        return $subscription;
    }

    /**
     * Cancel a subscription.
     */
    public function cancel(Subscription $subscription): Subscription
    {
        $subscription->status = 'cancelled';
        $subscription->save();

        return $subscription;
    }

    /**
     * Renew a subscription by extending the end date.
     * Deactivates all other active subscriptions for the same customer.
     */
    public function renew(Subscription $subscription, ?string $endDate = null): Subscription
    {
        // Deactivate other active subscriptions for this customer (excluding the current one)
        $this->deactivateOtherActiveSubscriptions($subscription->customer_id, $subscription->id);

        if ($endDate) {
            $subscription->end_date = $endDate;
        } else {
            // Extend by 1 month from current end date or today
            $baseDate = $subscription->end_date ?? now();
            $subscription->end_date = $baseDate->copy()->addMonth();
        }

        $subscription->status = 'active';
        $subscription->save();

        return $subscription;
    }

    /**
     * Deactivate all active subscriptions for a customer, optionally excluding a specific subscription.
     *
     * @param int $customerId The customer ID
     * @param int|null $excludeSubscriptionId Optional subscription ID to exclude from deactivation
     */
    protected function deactivateOtherActiveSubscriptions(int $customerId, ?int $excludeSubscriptionId = null): void
    {
        $query = Subscription::where('customer_id', $customerId)
            ->where('status', 'active');

        if ($excludeSubscriptionId !== null) {
            $query->where('id', '!=', $excludeSubscriptionId);
        }

        $query->update(['status' => 'cancelled']);
    }
}
