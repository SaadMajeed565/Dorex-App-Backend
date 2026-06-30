<?php

namespace App\Http\Controllers;

use App\Http\Requests\Task\TaskRequest;
use App\Http\Resources\Task\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    protected TaskService $taskService;

    public function __construct(TaskService $taskService)
    {
        $this->taskService = $taskService;
    }

    /**
     * Display a listing of tasks.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Task::with(['assignedEmployee.user', 'creator', 'customer.user', 'subscription']);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }
        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->has('overdue')) {
            $query->overdue();
        }

        $perPage = $request->get('per_page', 20);
        $tasks = $query->latest()->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => TaskResource::collection($tasks),
            'pagination' => [
                'current_page' => $tasks->currentPage(),
                'last_page'    => $tasks->lastPage(),
                'per_page'     => $tasks->perPage(),
                'total'        => $tasks->total(),
                'from'         => $tasks->firstItem(),
                'to'           => $tasks->lastItem(),
            ],
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(TaskRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['created_by'] = Auth::id();

        $task = $this->taskService->create($validated);

        return response()->json([
            'status' => true,
            'message' => 'Task created successfully.',
            'data' => new TaskResource($task->load(['assignedEmployee.user', 'creator', 'customer.user', 'subscription'])),
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show($id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task->load([
            'assignedEmployee.user.roles',
            'assignedEmployee.user.areaRelation',
            'creator',
            'customer.user',
            'subscription'
        ]);

        // Get task statistics for the assigned employee
        $employeeTaskStats = null;
        if ($task->assigned_to) {
            $employeeTaskStats = Task::where('assigned_to', $task->assigned_to)
                ->selectRaw('COUNT(*) as total')
                ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
                ->selectRaw("SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress")
                ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed")
                ->selectRaw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
                ->selectRaw("SUM(CASE WHEN due_date < NOW() AND status IN ('pending', 'in_progress') THEN 1 ELSE 0 END) as overdue")
                ->first();
        }

        return response()->json([
            'status' => true,
            'data' => new TaskResource($task),
            'employee_task_stats' => $employeeTaskStats ? [
                'total' => (int) ($employeeTaskStats->total ?? 0),
                'pending' => (int) ($employeeTaskStats->pending ?? 0),
                'in_progress' => (int) ($employeeTaskStats->in_progress ?? 0),
                'completed' => (int) ($employeeTaskStats->completed ?? 0),
                'cancelled' => (int) ($employeeTaskStats->cancelled ?? 0),
                'overdue' => (int) ($employeeTaskStats->overdue ?? 0),
            ] : null,
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(TaskRequest $request, $id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task = $this->taskService->update($task, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Task updated successfully.',
            'data' => new TaskResource($task->load(['assignedEmployee.user', 'creator', 'customer.user', 'subscription'])),
        ]);
    }

    /**
     * Remove the specified task (soft delete).
     */
    public function destroy($id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $this->taskService->delete($task);

        return response()->json([
            'status' => true,
            'message' => 'Task deleted successfully.',
        ]);
    }

    /**
     * Mark task as in progress.
     */
    public function start($id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task = $this->taskService->markAsInProgress($task);

        return response()->json([
            'status' => true,
            'message' => 'Task marked as in progress.',
            'data' => new TaskResource($task->load(['assignedEmployee.user', 'creator', 'customer.user', 'subscription'])),
        ]);
    }

    /**
     * Mark task as completed.
     */
    public function complete($id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task = $this->taskService->markAsCompleted($task);

        return response()->json([
            'status' => true,
            'message' => 'Task marked as completed.',
            'data' => new TaskResource($task->load(['assignedEmployee.user', 'creator', 'customer.user', 'subscription'])),
        ]);
    }

    /**
     * Get other tasks assigned to the same employee (with pagination).
     */
    public function getEmployeeTasks($id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $employeeId = $task->assigned_to;

        if (!$employeeId) {
            return response()->json([
                'status' => true,
                'data' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
            ]);
        }

        $page = request()->get('page', 1);
        $perPage = request()->get('per_page', 10);

        $otherTasks = Task::where('assigned_to', $employeeId)
            ->where('id', '!=', $task->id)
            ->with(['assignedEmployee.user', 'creator', 'customer.user', 'subscription'])
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'status' => true,
            'data' => TaskResource::collection($otherTasks->items()),
            'meta' => [
                'current_page' => $otherTasks->currentPage(),
                'last_page' => $otherTasks->lastPage(),
                'per_page' => $otherTasks->perPage(),
                'total' => $otherTasks->total(),
            ],
        ]);
    }
}
