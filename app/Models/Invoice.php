<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Invoice Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'subscription_id',
        'payment_id',
        'created_by',
        'period_start_date',
        'period_end_date',
        'package_snapshot_id',
        'billing_amount',
        'items',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'discount_amount',
        'discount_type',
        'total',
        'status',
        'delivery_status',
        'issue_date',
        'due_date',
        'sent_at',
        'paid_at',
        'notes',
        'terms',
        'currency',
    ];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'billing_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'period_start_date' => 'date',
        'period_end_date' => 'date',
        'issue_date' => 'datetime',
        'due_date' => 'datetime',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = static::generateInvoiceNumber();
            }
            $invoice->calculateTotals();
        });

        static::updating(function ($invoice) {
            if ($invoice->isDirty('items') || $invoice->isDirty('tax_rate') || $invoice->isDirty('discount_amount')) {
                $invoice->calculateTotals();
            }
        });
    }

    /**
     * Generate a unique invoice number.
     */
    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $year = date('Y');
        $month = date('m');
        
        $lastInvoice = static::withTrashed()
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInvoice && preg_match('/(\d+)$/', $lastInvoice->invoice_number, $matches)) {
            $sequence = intval($matches[1]) + 1;
        } else {
            $sequence = 1;
        }

        return sprintf('%s-%s%s-%04d', $prefix, $year, $month, $sequence);
    }

    /**
     * Calculate totals based on items.
     */
    public function calculateTotals(): void
    {
        $items = $this->items ?? [];
        
        $subtotal = collect($items)->sum(function ($item) {
            return ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
        });

        $this->subtotal = $subtotal;
        $this->tax_amount = $subtotal * ($this->tax_rate / 100);
        $this->total = $subtotal + $this->tax_amount - ($this->discount_amount ?? 0);
    }

    /**
     * Relationships
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function packageSnapshot(): BelongsTo
    {
        return $this->belongsTo(PackageSnapshot::class);
    }

    /** Payment that closed this invoice (when fully paid) — backward compatibility */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** All payments applied to this invoice (invoice_id on payments); used for partial/full payment tracking */
    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scopes
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
            ->whereNotIn('status', ['paid', 'cancelled']);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', ['unpaid', 'overdue', 'partial']);
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Helper methods
     */
    public function isDraft(): bool
    {
        return $this->delivery_status === 'draft';
    }

    public function isSent(): bool
    {
        return $this->delivery_status === 'sent';
    }

    public function isUnpaid(): bool
    {
        return $this->status === 'unpaid';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'overdue' ||
               ($this->due_date && $this->due_date->isPast() && !$this->isPaid());
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBeEdited(): bool
    {
        return in_array($this->delivery_status, ['draft']);
    }

    public function canBeSent(): bool
    {
        return in_array($this->delivery_status, ['draft', 'sent', 'failed']);
    }

    public function canBePaid(): bool
    {
        return in_array($this->status, ['unpaid', 'overdue', 'partial']);
    }

    public function markAsSent(): void
    {
        $this->update([
            'delivery_status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function markAsPaid(?int $paymentId = null): void
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_id' => $paymentId,
        ]);
    }

    public function markAsOverdue(): void
    {
        if ($this->isOverdue() && $this->status !== 'overdue') {
            $this->update(['status' => 'overdue']);
        }
    }

    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }

    /**
     * Get formatted invoice number with prefix.
     */
    public function getFormattedNumberAttribute(): string
    {
        return $this->invoice_number ?? '';
    }

    /**
     * Sum of payments applied to this invoice (only status = paid; refunded payments do not count).
     */
    public function getAmountPaidAttribute(): float
    {
        return (float) $this->payments()->where('status', 'paid')->sum('amount');
    }

    /**
     * Amount still due (total - amount paid).
     */
    public function getAmountDueAttribute(): float
    {
        $total = (float) $this->total;
        $paid = $this->amount_paid;
        return max(0, $total - $paid);
    }
}

