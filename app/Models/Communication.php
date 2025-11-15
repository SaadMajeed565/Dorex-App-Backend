<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Communication Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class Communication extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type',
        'recipient_type',
        'subject',
        'message',
        'template_id',
        'template_variables',
        'send_immediately',
        'scheduled_at',
        'status',
        'sent_at',
        'open_rate',
        'click_rate',
        'total_recipients',
        'delivered_count',
        'opened_count',
        'clicked_count',
        'failed_count',
        'created_by',
    ];

    protected $casts = [
        'send_immediately' => 'boolean',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'open_rate' => 'decimal:2',
        'click_rate' => 'decimal:2',
        'total_recipients' => 'integer',
        'delivered_count' => 'integer',
        'opened_count' => 'integer',
        'clicked_count' => 'integer',
        'failed_count' => 'integer',
        'template_variables' => 'array',
    ];

    /**
     * Get the user who created this communication.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all recipients of this communication.
     */
    public function recipients()
    {
        return $this->hasMany(CommunicationRecipient::class);
    }

    /**
     * Template used for this communication.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CommunicationTemplate::class);
    }

    /**
     * Check if communication can be sent.
     */
    public function canBeSent(): bool
    {
        return in_array($this->status, ['Draft', 'Scheduled', 'Sending']) && 
               ($this->send_immediately || ($this->scheduled_at && $this->scheduled_at->isPast()));
    }
}
