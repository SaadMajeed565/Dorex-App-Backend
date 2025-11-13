<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'package_id',
        'supervisor_id',
        'start_date',
        'end_date',
        'status',
        'package_snapshot',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'package_snapshot' => 'array',
    ];

    // ---------------------------
    // Relationships
    // ---------------------------

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // ---------------------------
    // Scopes & Helpers
    // ---------------------------

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isExpired(): bool
    {
        return $this->end_date && now()->greaterThan($this->end_date);
    }

    public function canBeRenewed(): bool
    {
        return $this->isActive() || $this->isExpired();
    }
}
