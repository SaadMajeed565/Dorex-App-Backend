<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Get revenue report.
     */
    public function revenue(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());

        $payments = Payment::whereBetween('pay_date', [$startDate, $endDate])
            ->orWhereBetween('created_at', [$startDate, $endDate])
            ->get();

        $totalRevenue = $payments->sum('amount');
        $totalDiscounts = $payments->sum('discount');
        $totalLateFees = $payments->sum('late_fee');
        $netRevenue = $totalRevenue - $totalDiscounts + $totalLateFees;

        // Group by date
        $dailyRevenue = $payments->groupBy(function ($payment) {
            return $payment->pay_date?->format('Y-m-d') ?? $payment->created_at->format('Y-m-d');
        })->map(function ($group) {
            return $group->sum('amount');
        });

        return response()->json([
            'status' => true,
            'data' => [
                'period' => [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ],
                'summary' => [
                    'total_revenue' => (float) $totalRevenue,
                    'total_discounts' => (float) $totalDiscounts,
                    'total_late_fees' => (float) $totalLateFees,
                    'net_revenue' => (float) $netRevenue,
                    'payment_count' => $payments->count(),
                ],
                'daily_revenue' => $dailyRevenue,
            ],
        ]);
    }

    /**
     * Get subscription analytics.
     */
    public function subscriptions(Request $request): JsonResponse
    {
        $active = Subscription::where('status', 'active')->count();
        $paused = Subscription::where('status', 'paused')->count();
        $cancelled = Subscription::where('status', 'cancelled')->count();
        $expired = Subscription::where('status', 'expired')->count();
        $total = Subscription::count();

        // By package
        $byPackage = Subscription::with('package')
            ->select('package_id', DB::raw('count(*) as count'))
            ->groupBy('package_id')
            ->get()
            ->map(function ($item) {
                return [
                    'package_id' => $item->package_id,
                    'package_name' => $item->package->name ?? 'Unknown',
                    'count' => $item->count,
                ];
            });

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total' => $total,
                    'active' => $active,
                    'paused' => $paused,
                    'cancelled' => $cancelled,
                    'expired' => $expired,
                ],
                'by_package' => $byPackage,
            ],
        ]);
    }

    /**
     * Get customer analytics.
     */
    public function customers(): JsonResponse
    {
        $total = Customer::count();
        $withActiveSubscriptions = Customer::has('subscriptions', '>', 0)
            ->whereHas('subscriptions', function ($query) {
                $query->where('status', 'active');
            })
            ->count();

        $withOutstandingBalance = Customer::with('payments', 'subscriptions')
            ->get()
            ->filter(function ($customer) {
                return $customer->outstanding_balance > 0;
            })
            ->count();

        return response()->json([
            'status' => true,
            'data' => [
                'total_customers' => $total,
                'with_active_subscriptions' => $withActiveSubscriptions,
                'with_outstanding_balance' => $withOutstandingBalance,
                'without_subscriptions' => $total - $withActiveSubscriptions,
            ],
        ]);
    }

    /**
     * Get task analytics.
     */
    public function tasks(): JsonResponse
    {
        $total = Task::count();
        $pending = Task::where('status', 'pending')->count();
        $inProgress = Task::where('status', 'in_progress')->count();
        $completed = Task::where('status', 'completed')->count();
        $overdue = Task::overdue()->count();

        // By priority
        $byPriority = Task::select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->get()
            ->pluck('count', 'priority');

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total' => $total,
                    'pending' => $pending,
                    'in_progress' => $inProgress,
                    'completed' => $completed,
                    'overdue' => $overdue,
                ],
                'by_priority' => $byPriority,
            ],
        ]);
    }

    /**
     * Get complaint analytics.
     */
    public function complaints(): JsonResponse
    {
        $total = Complaint::count();
        $open = Complaint::where('status', 'open')->count();
        $inProgress = Complaint::where('status', 'in_progress')->count();
        $resolved = Complaint::where('status', 'resolved')->count();
        $closed = Complaint::where('status', 'closed')->count();

        // By priority
        $byPriority = Complaint::select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->get()
            ->pluck('count', 'priority');

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total' => $total,
                    'open' => $open,
                    'in_progress' => $inProgress,
                    'resolved' => $resolved,
                    'closed' => $closed,
                ],
                'by_priority' => $byPriority,
            ],
        ]);
    }

    /**
     * Get dashboard summary.
     */
    public function dashboard(): JsonResponse
    {
        $revenue = Payment::whereMonth('pay_date', now()->month)
            ->orWhereMonth('created_at', now()->month)
            ->sum('amount');

        $activeSubscriptions = Subscription::where('status', 'active')->count();
        $pendingTasks = Task::where('status', 'pending')->count();
        $openComplaints = Complaint::where('status', 'open')->count();

        return response()->json([
            'status' => true,
            'data' => [
                'monthly_revenue' => (float) $revenue,
                'active_subscriptions' => $activeSubscriptions,
                'pending_tasks' => $pendingTasks,
                'open_complaints' => $openComplaints,
            ],
        ]);
    }
}
