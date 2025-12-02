<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Complaint Model
 *
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Complaint extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'customer_id',
        'assigned_to',
        'subject',
        'description',
        'priority',
        'category',
        'status',
        'resolution',
    ];

    /**
     * Default attribute casting.
     */
    protected $casts = [
        'priority' => 'string',
        'category' => 'string',
        'status'   => 'string',
    ];

    /**
     * Relationships
     */

    // Each complaint belongs to a customer
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Complaint may be assigned to an employee
    public function assignedEmployee()
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }

    /**
     * Scope: optional helper to filter by status or priority.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }
}
