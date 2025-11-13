<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\DB;

class TaskService
{
    /**
     * Create a new task record.
     */
    public function create(array $data): Task
    {
        return DB::transaction(function () use ($data) {
            return Task::create([
                'assigned_to' => $data['assigned_to'] ?? null,
                'created_by' => $data['created_by'] ?? auth()->id(),
                'customer_id' => $data['customer_id'] ?? null,
                'subscription_id' => $data['subscription_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'status' => $data['status'] ?? 'pending',
                'type' => $data['type'] ?? 'other',
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]);
        });
    }

    /**
     * Update an existing task record.
     */
    public function update(Task $task, array $data): Task
    {
        return DB::transaction(function () use ($task, $data) {
            $task->update([
                'assigned_to' => $data['assigned_to'] ?? $task->assigned_to,
                'customer_id' => $data['customer_id'] ?? $task->customer_id,
                'subscription_id' => $data['subscription_id'] ?? $task->subscription_id,
                'title' => $data['title'] ?? $task->title,
                'description' => $data['description'] ?? $task->description,
                'priority' => $data['priority'] ?? $task->priority,
                'status' => $data['status'] ?? $task->status,
                'type' => $data['type'] ?? $task->type,
                'due_date' => $data['due_date'] ?? $task->due_date,
                'notes' => $data['notes'] ?? $task->notes,
                'metadata' => $data['metadata'] ?? $task->metadata,
            ]);

            // Auto-update timestamps based on status
            if (isset($data['status'])) {
                if ($data['status'] === 'in_progress' && !$task->started_at) {
                    $task->update(['started_at' => now()]);
                }
                if ($data['status'] === 'completed' && !$task->completed_at) {
                    $task->update(['completed_at' => now()]);
                }
            }

            return $task->fresh();
        });
    }

    /**
     * Delete a task (soft delete).
     */
    public function delete(Task $task): bool
    {
        return DB::transaction(function () use ($task) {
            return $task->delete();
        });
    }

    /**
     * Mark task as in progress.
     */
    public function markAsInProgress(Task $task): Task
    {
        $task->markAsInProgress();
        return $task->fresh();
    }

    /**
     * Mark task as completed.
     */
    public function markAsCompleted(Task $task): Task
    {
        $task->markAsCompleted();
        return $task->fresh();
    }
}

