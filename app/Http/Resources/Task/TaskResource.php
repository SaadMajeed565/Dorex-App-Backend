<?php

namespace App\Http\Resources\Task;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'status' => $this->status,
            'type' => $this->type,
            'due_date' => $this->due_date?->toDateString(),
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'notes' => $this->notes,
            'metadata' => $this->metadata,
            'is_overdue' => $this->isOverdue(),
            'assigned_employee' => $this->whenLoaded('assignedEmployee', function () {
                $user = $this->assignedEmployee->user;
                if (!$user) {
                    return null;
                }

                // Get roles
                $roles = $user->relationLoaded('roles')
                    ? $user->roles->pluck('name')->values()->all()
                    : [];

                // Get area name if area relation is loaded
                $area = null;
                if ($user->relationLoaded('areaRelation') && $user->areaRelation) {
                    $area = $user->areaRelation->name;
                } elseif ($user->area) {
                    $area = $user->area; // Fallback to area ID if name not loaded
                }

                return [
                    'id' => $this->assignedEmployee->id,
                    'name' => $user->name ?? 'Unknown',
                    'email' => $user->email ?? null,
                    'phone' => $user->phone ?? null,
                    'alternative_phone' => $user->alternative_phone ?? null,
                    'area' => $area,
                    'designation' => $this->assignedEmployee->designation ?? ($roles[0] ?? null),
                    'roles' => $roles,
                ];
            }),
            'creator' => $this->whenLoaded('creator', function () {
                return [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                    'email' => $this->creator->email,
                ];
            }),
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->user->name ?? 'Unknown',
                    'email' => $this->customer->user->email ?? null,
                ];
            }),
            'subscription' => $this->whenLoaded('subscription', function () {
                return [
                    'id' => $this->subscription->id,
                    'status' => $this->subscription->status,
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
