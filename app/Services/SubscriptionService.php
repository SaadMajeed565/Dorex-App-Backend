<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\Package;

class SubscriptionService
{
    /**
     * Create a new subscription record.
     */
    public function create(array $data): Subscription
    {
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
            'status'           => $data['status'] ?? 'active',
            'package_snapshot' => $snapshot,
        ]);
    }

    /**
     * Update an existing subscription record.
     */
    public function update(Subscription $subscription, array $data): Subscription
    {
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
            'customer_id'      => $data['customer_id'] ?? $subscription->customer_id,
            'package_id'       => $data['package_id'] ?? $subscription->package_id,
            'supervisor_id'    => $data['supervisor_id'] ?? $subscription->supervisor_id,
            'start_date'       => $data['start_date'] ?? $subscription->start_date,
            'end_date'         => $data['end_date'] ?? $subscription->end_date,
            'status'           => $data['status'] ?? $subscription->status,
            'package_snapshot' => $data['package_snapshot'] ?? $subscription->package_snapshot,
        ])->save();

        return $subscription;
    }

    /**
     * Toggle subscription status between 'active' and 'paused'.
     */
    public function toggleStatus(Subscription $subscription): Subscription
    {
        $subscription->status = $subscription->status === 'active' ? 'paused' : 'active';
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
     */
    public function activate(Subscription $subscription): Subscription
    {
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
     */
    public function renew(Subscription $subscription, ?string $endDate = null): Subscription
    {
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
}
