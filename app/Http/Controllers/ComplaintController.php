<?php

namespace App\Http\Controllers;

use App\Http\Requests\Complaint\ComplaintRequest;
use App\Http\Resources\Complaint\ComplaintResource;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ComplaintController extends Controller
{
    protected ComplaintService $complaintService;

    public function __construct(ComplaintService $complaintService)
    {
        $this->complaintService = $complaintService;
    }

    /**
     * Display a listing of complaints.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Complaint::with(['customer.user', 'assignedEmployee.user']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer.user', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                })->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('ticket_number', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $perPage = $request->get('per_page', 15);
        $paginator = $query->latest()->paginate($perPage);

        return response()->json([
            'status' => true,
            'complaints' => ComplaintResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    /**
     * Store a newly created complaint.
     */
    public function store(ComplaintRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $complaint = DB::transaction(function () use ($validated) {
            return $this->complaintService->create($validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Complaint created successfully',
            'complaint' => new ComplaintResource($complaint->load(['customer.user', 'assignedEmployee.user'])),
        ], 201);
    }

    /**
     * Display the specified complaint.
     */
    public function show($id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        $complaint->load(['customer.user', 'assignedEmployee.user']);

        // Get complaint statistics for this customer
        $customerId = $complaint->customer_id;
        $complaintStats = Complaint::where('customer_id', $customerId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open")
            ->selectRaw("SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress")
            ->selectRaw("SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved")
            ->selectRaw("SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed")
            ->first();

        return response()->json([
            'status' => true,
            'message' => 'Complaint retrieved successfully',
            'complaint' => new ComplaintResource($complaint),
            'customer_complaint_stats' => [
                'total' => (int) ($complaintStats->total ?? 0),
                'open' => (int) ($complaintStats->open ?? 0),
                'in_progress' => (int) ($complaintStats->in_progress ?? 0),
                'resolved' => (int) ($complaintStats->resolved ?? 0),
                'closed' => (int) ($complaintStats->closed ?? 0),
            ],
        ]);
    }

    /**
     * Get other complaints from the same customer (with pagination).
     */
    public function getCustomerComplaints($id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        $customerId = $complaint->customer_id;

        $page = request()->get('page', 1);
        $perPage = request()->get('per_page', 10);

        $otherComplaints = Complaint::where('customer_id', $customerId)
            ->where('id', '!=', $complaint->id)
            ->with(['assignedEmployee.user'])
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'status' => true,
            'data' => ComplaintResource::collection($otherComplaints->items()),
            'meta' => [
                'current_page' => $otherComplaints->currentPage(),
                'last_page' => $otherComplaints->lastPage(),
                'per_page' => $otherComplaints->perPage(),
                'total' => $otherComplaints->total(),
            ],
        ]);
    }

    /**
     * Update the specified complaint.
     */
    public function update(ComplaintRequest $request, $id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        $validated = $request->validated();

        $complaint = DB::transaction(function () use ($complaint, $validated) {
            return $this->complaintService->update($complaint, $validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Complaint updated successfully',
            'complaint' => new ComplaintResource($complaint->load(['customer.user', 'assignedEmployee.user'])),
        ]);
    }

    /**
     * Remove the specified complaint from storage.
     */
    public function destroy($id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        DB::transaction(function () use ($complaint) {
            $this->complaintService->delete($complaint);
        });

        return response()->json([
            'status' => true,
            'message' => 'Complaint deleted successfully',
        ]);
    }

    /**
     * Get analytics data for complaints with date filtering.
     */
    public function analytics(Request $request): JsonResponse
    {
        $dateRange = $request->get('date_range', 'Last 7 days');

        // Calculate date ranges
        $now = Carbon::now();
        $startDate = null;
        $endDate = $now->copy()->endOfDay();
        $prevStartDate = null;
        $prevEndDate = null;

        switch ($dateRange) {
            case 'Today':
                $startDate = $now->copy()->startOfDay();
                $prevStartDate = $now->copy()->subDay()->startOfDay();
                $prevEndDate = $now->copy()->subDay()->endOfDay();
                break;
            case 'Yesterday':
                $startDate = $now->copy()->subDay()->startOfDay();
                $endDate = $now->copy()->subDay()->endOfDay();
                $prevStartDate = $now->copy()->subDays(2)->startOfDay();
                $prevEndDate = $now->copy()->subDays(2)->endOfDay();
                break;
            case 'Last 7 days':
                $startDate = $now->copy()->subDays(7)->startOfDay();
                $prevStartDate = $now->copy()->subDays(14)->startOfDay();
                $prevEndDate = $now->copy()->subDays(7)->endOfDay();
                break;
            case 'Last 28 days':
                $startDate = $now->copy()->subDays(28)->startOfDay();
                $prevStartDate = $now->copy()->subDays(56)->startOfDay();
                $prevEndDate = $now->copy()->subDays(28)->endOfDay();
                break;
            case 'Last 90 days':
                $startDate = $now->copy()->subDays(90)->startOfDay();
                $prevStartDate = $now->copy()->subDays(180)->startOfDay();
                $prevEndDate = $now->copy()->subDays(90)->endOfDay();
                break;
            case 'This month':
                $startDate = $now->copy()->startOfMonth();
                $prevStartDate = $now->copy()->subMonth()->startOfMonth();
                $prevEndDate = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'Last month':
                $startDate = $now->copy()->subMonth()->startOfMonth();
                $endDate = $now->copy()->subMonth()->endOfMonth();
                $prevStartDate = $now->copy()->subMonths(2)->startOfMonth();
                $prevEndDate = $now->copy()->subMonths(2)->endOfMonth();
                break;
            default:
                $startDate = $now->copy()->subDays(7)->startOfDay();
                $prevStartDate = $now->copy()->subDays(14)->startOfDay();
                $prevEndDate = $now->copy()->subDays(7)->endOfDay();
        }

        // Get current period complaints
        $currentComplaints = Complaint::with(['customer.user', 'assignedEmployee.user'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        // Get previous period complaints
        $previousComplaints = [];
        if ($prevStartDate && $prevEndDate) {
            $previousComplaints = Complaint::with(['customer.user', 'assignedEmployee.user'])
                ->whereBetween('created_at', [$prevStartDate, $prevEndDate])
                ->get();
        }

        // Calculate metrics
        $total = $currentComplaints->count();
        $prevTotal = count($previousComplaints);

        // Calculate delta with proper handling of edge cases
        $totalDelta = 0;
        if ($prevTotal > 0) {
            $totalDelta = (($total - $prevTotal) / $prevTotal) * 100;
        } elseif ($total > 0 && $prevTotal == 0) {
            $totalDelta = 100; // 100% increase from 0
        } elseif ($total == 0 && $prevTotal > 0) {
            $totalDelta = -100; // 100% decrease to 0
        }

        // Normalize status function
        $normalizeStatus = function($status) {
            if (!$status) return 'Open';
            $s = strtolower($status);
            if (in_array($s, ['open', 'new', 'pending'])) return 'Open';
            if (in_array($s, ['in progress', 'in_progress', 'processing', 'assigned'])) return 'In Progress';
            if (in_array($s, ['resolved', 'completed'])) return 'Resolved';
            if (in_array($s, ['closed', 'cancelled'])) return 'Closed';
            return ucfirst($status);
        };

        $open = $currentComplaints->filter(fn($c) => $normalizeStatus($c->status) === 'Open')->count();
        $prevOpen = collect($previousComplaints)->filter(fn($c) => $normalizeStatus($c->status) === 'Open')->count();

        $openDelta = 0;
        if ($prevOpen > 0) {
            $openDelta = (($open - $prevOpen) / $prevOpen) * 100;
        } elseif ($open > 0 && $prevOpen == 0) {
            $openDelta = 100;
        } elseif ($open == 0 && $prevOpen > 0) {
            $openDelta = -100;
        }

        $resolved = $currentComplaints->filter(fn($c) => $normalizeStatus($c->status) === 'Resolved')->count();
        $prevResolved = collect($previousComplaints)->filter(fn($c) => $normalizeStatus($c->status) === 'Resolved')->count();

        $resolvedDelta = 0;
        if ($prevResolved > 0) {
            $resolvedDelta = (($resolved - $prevResolved) / $prevResolved) * 100;
        } elseif ($resolved > 0 && $prevResolved == 0) {
            $resolvedDelta = 100;
        } elseif ($resolved == 0 && $prevResolved > 0) {
            $resolvedDelta = -100;
        }

        // Calculate average resolution time
        $resolvedComplaints = $currentComplaints->filter(function ($c) use ($normalizeStatus) {
            $status = $normalizeStatus($c->status);
            return in_array($status, ['Resolved', 'Closed']);
        });

        $totalResolutionDays = 0;
        $resolvedComplaints->each(function ($c) use (&$totalResolutionDays) {
            if ($c->updated_at && $c->created_at) {
                $days = $c->created_at->diffInDays($c->updated_at);
                $totalResolutionDays += max(0, $days);
            }
        });

        $avgResolutionDays = $resolvedComplaints->count() > 0
            ? round($totalResolutionDays / $resolvedComplaints->count(), 1)
            : 0;

        // Previous period average resolution time
        $prevResolvedComplaints = collect($previousComplaints)->filter(function ($c) use ($normalizeStatus) {
            $status = $normalizeStatus($c->status);
            return in_array($status, ['Resolved', 'Closed']);
        });

        $prevTotalResolutionDays = 0;
        $prevResolvedComplaints->each(function ($c) use (&$prevTotalResolutionDays) {
            if ($c->updated_at && $c->created_at) {
                $days = $c->created_at->diffInDays($c->updated_at);
                $prevTotalResolutionDays += max(0, $days);
            }
        });

        $prevAvgResolutionDays = $prevResolvedComplaints->count() > 0
            ? round($prevTotalResolutionDays / $prevResolvedComplaints->count(), 1)
            : 0;

        $resolutionDelta = 0;
        if ($prevAvgResolutionDays > 0) {
            $resolutionDelta = (($avgResolutionDays - $prevAvgResolutionDays) / $prevAvgResolutionDays) * 100;
        } elseif ($avgResolutionDays > 0 && $prevAvgResolutionDays == 0) {
            $resolutionDelta = 100; // Increased from 0
        } elseif ($avgResolutionDays == 0 && $prevAvgResolutionDays > 0) {
            $resolutionDelta = -100; // Decreased to 0 (good for resolution time)
        }

        // Status distribution - use already normalized statuses
        $statusCounts = $currentComplaints->groupBy(function($c) use ($normalizeStatus) {
            return $normalizeStatus($c->status);
        })->map->count();

        $statusDistribution = collect([
            ['status' => 'Open', 'count' => $statusCounts->get('Open', 0), 'color' => 'text-rose-600'],
            ['status' => 'In Progress', 'count' => $statusCounts->get('In Progress', 0), 'color' => 'text-amber-600'],
            ['status' => 'Resolved', 'count' => $statusCounts->get('Resolved', 0), 'color' => 'text-emerald-600'],
            ['status' => 'Closed', 'count' => $statusCounts->get('Closed', 0), 'color' => 'text-gray-600'],
        ])->filter(fn($s) => $s['count'] > 0)->values()->toArray();

        // Category distribution
        $categoryMap = $currentComplaints->groupBy('category')->map->count();
        $categoryDistribution = $categoryMap->map(function ($count, $category) use ($total) {
            return [
                'category' => $category ?: 'Other',
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 0) : 0,
            ];
        })->sortByDesc('count')->take(4)->values();

        return response()->json([
            'status' => true,
            'data' => [
                'complaints' => ComplaintResource::collection($currentComplaints),
                'metrics' => [
                    ['key' => 'total', 'label' => 'Total Complaints', 'value' => $total, 'delta' => $totalDelta, 'suffix' => '', 'icon' => 'fa-ticket'],
                    ['key' => 'open', 'label' => 'Open Tickets', 'value' => $open, 'delta' => $openDelta, 'suffix' => '', 'icon' => 'fa-exclamation-circle'],
                    ['key' => 'resolved', 'label' => 'Resolved', 'value' => $resolved, 'delta' => $resolvedDelta, 'suffix' => '', 'icon' => 'fa-check-circle'],
                    ['key' => 'resolution', 'label' => 'Avg Resolution', 'value' => $avgResolutionDays, 'delta' => $resolutionDelta, 'suffix' => ' days', 'icon' => 'fa-clock'],
                ],
                'status_distribution' => array_filter($statusDistribution, fn($s) => $s['count'] > 0),
                'category_distribution' => $categoryDistribution,
            ],
        ]);
    }
}
