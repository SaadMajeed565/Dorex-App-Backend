<?php

namespace App\Http\Controllers;

use App\Http\Requests\Task\TaskRequest;
use App\Http\Resources\Task\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $tasks = $query->latest()->paginate(20);

        return response()->json([
            'status' => true,
            'data' => TaskResource::collection($tasks),
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(TaskRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['created_by'] = auth()->id();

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
        $task->load(['assignedEmployee.user', 'creator', 'customer.user', 'subscription']);

        return response()->json([
            'status' => true,
            'data' => new TaskResource($task),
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
}
