<?php

namespace App\Services;

use App\Models\Complaint;
use Illuminate\Support\Facades\DB;

class ComplaintService
{
    /**
     * Create a new complaint record.
     */
    public function create(array $data): Complaint
    {
        return DB::transaction(function () use ($data) {
            return Complaint::create([
                'customer_id' => $data['customer_id'],
                'assigned_to' => $data['assigned_to'] ?? null,
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'category' => $data['category'],
                'status' => $data['status'] ?? 'open',
                'resolution' => $data['resolution'] ?? null,
            ]);
        });
    }

    /**
     * Update an existing complaint record.
     */
    public function update(Complaint $complaint, array $data): Complaint
    {
        return DB::transaction(function () use ($complaint, $data) {
            $complaint->update([
                'customer_id' => $data['customer_id'] ?? $complaint->customer_id,
                'assigned_to' => $data['assigned_to'] ?? $complaint->assigned_to,
                'subject' => $data['subject'] ?? $complaint->subject,
                'description' => $data['description'] ?? $complaint->description,
                'priority' => $data['priority'] ?? $complaint->priority,
                'category' => $data['category'] ?? $complaint->category,
                'status' => $data['status'] ?? $complaint->status,
                'resolution' => $data['resolution'] ?? $complaint->resolution,
            ]);

            return $complaint->fresh();
        });
    }

    /**
     * Delete a complaint (soft delete if enabled).
     */
    public function delete(Complaint $complaint): bool
    {
        return DB::transaction(function () use ($complaint) {
            return $complaint->delete();
        });
    }
}

