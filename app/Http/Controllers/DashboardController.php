<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Provide an optimized overview payload for the dashboard.
     */
    public function overview(): JsonResponse
    {
        $now = now();

        // Customers
        $customerCounts = Customer::query()
            ->join('users', 'customers.user_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->selectRaw("LOWER(COALESCE(users.status, 'unknown')) as status")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalCustomers = (int) Customer::count();

        $customersActive = (int) $customerCounts->get('active', 0);
        $customersSuspended = (int) $customerCounts->get('suspended', 0);
        $customersInactive = (int) $customerCounts->get('inactive', 0);

        $customerStatusBreakdown = $customerCounts
            ->map(function ($count, $status) {
                $normalized = str_replace(' ', '_', strtolower($status ?? 'unknown'));
                $colors = [
                    'active' => 'bg-green-500',
                    'suspended' => 'bg-yellow-500',
                    'inactive' => 'bg-gray-500',
                ];

                return [
                    'status' => ucwords(str_replace('_', ' ', $normalized)),
                    'key' => $normalized,
                    'count' => (int) $count,
                    'color' => $colors[$normalized] ?? 'bg-indigo-500',
                ];
            })
            ->values();

        $topAreas = Customer::query()
            ->join('users', 'customers.user_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->selectRaw("COALESCE(users.area, 'Unknown') as area")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('area')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'area' => $row->area ?? 'Unknown',
                'customers' => (int) $row->total,
            ])
            ->values();

        $recentCustomers = Customer::with(['user:id,name,status'])
            ->latest('customers.created_at')
            ->limit(5)
            ->get(['id', 'user_id', 'created_at'])
            ->map(fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->user?->name,
                'status' => $this->formatStatus($customer->user?->status),
                'created_at' => $customer->created_at,
            ])
            ->values();

        // Subscriptions
        $subscriptionCounts = Subscription::selectRaw("LOWER(COALESCE(status, 'unknown')) as status")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalSubscriptions = (int) $subscriptionCounts->sum();
        $subscriptionsActive = (int) $subscriptionCounts->get('active', 0);
        $subscriptionsCancelled = (int) ($subscriptionCounts->get('cancelled', 0) + $subscriptionCounts->get('canceled', 0));
        $subscriptionsPaused = (int) $subscriptionCounts->get('paused', 0);

        $subscriptionGrowth = Subscription::selectRaw("DATE_FORMAT(created_at, '%Y-%m-01') as period")
            ->selectRaw('COUNT(*) as total')
            ->where('created_at', '>=', $now->copy()->subMonths(5)->startOfMonth())
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(fn ($row) => [
                'month' => Carbon::parse($row->period)->format('M Y'),
                'count' => (int) $row->total,
            ])
            ->values();

        $recentSubscriptions = Subscription::with(['customer.user:id,name', 'package:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($subscription) {
                $packageName = $subscription->package->name
                    ?? $subscription->package_snapshot['name']
                    ?? null;

                return [
                    'id' => $subscription->id,
                    'customer' => [
                        'id' => $subscription->customer?->id,
                        'name' => $subscription->customer?->user?->name,
                    ],
                    'package' => [
                        'name' => $packageName,
                    ],
                    'status' => $this->formatStatus($subscription->status),
                    'created_at' => $subscription->created_at,
                    'start_date' => $subscription->start_date,
                ];
            })
            ->values();

        // Payments
        $totalPayments = Payment::count();
        $totalPaymentAmount = (float) Payment::sum('amount');

        $paymentTrend = Payment::selectRaw('DATE(created_at) as date')
            ->selectRaw('SUM(amount) as total')
            ->where('created_at', '>=', $now->copy()->subDays(6)->startOfDay())
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => [
                'date' => Carbon::parse($row->date)->format('M d'),
                'amount' => (float) $row->total,
            ])
            ->values();

        $recentPayments = Payment::with('customer.user:id,name')
            ->latest()
            ->limit(5)
            ->get(['id', 'customer_id', 'amount', 'created_at'])
            ->map(function ($payment) {
                $amount = (float) $payment->amount;

                return [
                    'id' => $payment->id,
                    'customer' => [
                        'id' => $payment->customer?->id,
                        'name' => $payment->customer?->user?->name,
                    ],
                    'amount' => $amount,
                    'amountCents' => (int) round($amount * 100),
                    'created_at' => $payment->created_at,
                ];
            })
            ->values();

        // Complaints
        $complaintCounts = Complaint::selectRaw("LOWER(COALESCE(status, 'unknown')) as status")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalComplaints = (int) $complaintCounts->sum();
        $complaintsOpen = (int) $complaintCounts->get('open', 0);
        $complaintsInProgress = (int) ($complaintCounts->get('in_progress', 0) + $complaintCounts->get('in progress', 0));
        $complaintsResolved = (int) $complaintCounts->get('resolved', 0);
        $complaintsClosed = (int) $complaintCounts->get('closed', 0);

        $complaintStatusBreakdown = collect([
            ['status' => 'Open', 'key' => 'open', 'count' => $complaintsOpen, 'color' => 'bg-red-500'],
            ['status' => 'In Progress', 'key' => 'in_progress', 'count' => $complaintsInProgress, 'color' => 'bg-yellow-500'],
            ['status' => 'Resolved', 'key' => 'resolved', 'count' => $complaintsResolved, 'color' => 'bg-green-500'],
        ])->when($complaintsClosed > 0, function ($collection) use ($complaintsClosed) {
            return $collection->push([
                'status' => 'Closed',
                'key' => 'closed',
                'count' => $complaintsClosed,
                'color' => 'bg-gray-500',
            ]);
        })->values();

        $recentComplaints = Complaint::with('customer.user:id,name')
            ->latest()
            ->limit(5)
            ->get(['id', 'customer_id', 'subject', 'status', 'created_at'])
            ->map(fn ($complaint) => [
                'id' => $complaint->id,
                'subject' => $complaint->subject,
                'status' => $this->formatStatus($complaint->status),
                'created_at' => $complaint->created_at,
                'customer' => [
                    'id' => $complaint->customer?->id,
                    'name' => $complaint->customer?->user?->name,
                ],
            ])
            ->values();

        // Ancillary module counts
        $areasTotal = (int) Area::count();
        $packagesTotal = (int) Package::count();
        $packagesActive = (int) Package::where('is_active', true)->count();

        $employeesTotal = (int) Employee::count();
        $employeesActive = (int) Employee::whereHas('user', function ($query) {
            $query->where('status', 'active');
        })->count();

        $equipmentTotal = (int) Equipment::count();
        $equipmentActive = (int) Equipment::where('status', 'active')->count();
        $equipmentMaintenance = (int) Equipment::where('status', 'maintenance')->count();
        $equipmentOffline = (int) Equipment::where('status', 'offline')->count();

        return response()->json([
            'status' => true,
            'data' => [
                'customers' => [
                    'total' => $totalCustomers,
                    'active' => $customersActive,
                    'suspended' => $customersSuspended,
                    'inactive' => $customersInactive,
                    'status_breakdown' => $customerStatusBreakdown,
                    'top_areas' => $topAreas,
                    'recent' => $recentCustomers,
                ],
                'subscriptions' => [
                    'total' => $totalSubscriptions,
                    'active' => $subscriptionsActive,
                    'cancelled' => $subscriptionsCancelled,
                    'paused' => $subscriptionsPaused,
                    'total_revenue' => $totalPaymentAmount,
                    'growth' => $subscriptionGrowth,
                    'recent' => $recentSubscriptions,
                ],
                'payments' => [
                    'total' => $totalPayments,
                    'total_amount' => $totalPaymentAmount,
                    'trend' => $paymentTrend,
                    'recent' => $recentPayments,
                ],
                'complaints' => [
                    'total' => $totalComplaints,
                    'open' => $complaintsOpen,
                    'in_progress' => $complaintsInProgress,
                    'resolved' => $complaintsResolved,
                    'status_breakdown' => $complaintStatusBreakdown,
                    'recent' => $recentComplaints,
                ],
                'areas' => [
                    'total' => $areasTotal,
                ],
                'packages' => [
                    'total' => $packagesTotal,
                    'active' => $packagesActive,
                ],
                'employees' => [
                    'total' => $employeesTotal,
                    'active' => $employeesActive,
                ],
                'equipment' => [
                    'total' => $equipmentTotal,
                    'active' => $equipmentActive,
                    'maintenance' => $equipmentMaintenance,
                    'offline' => $equipmentOffline,
                ],
            ],
        ]);
    }

    private function formatStatus(?string $status): string
    {
        if (!$status) {
            return 'Unknown';
        }

        return ucwords(str_replace('_', ' ', strtolower($status)));
    }
}

