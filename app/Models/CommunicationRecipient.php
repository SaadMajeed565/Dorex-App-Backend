<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * CommunicationRecipient Model
 * 
 * IMPORTANT: This model does NOT use BelongsToTenant trait because:
 * - In multi-database tenant setup, each tenant has its own isolated database
 * - No tenant_id column is needed - database isolation is handled at connection level
 */
class CommunicationRecipient extends Model
{
    protected $fillable = [
        'communication_id',
        'recipient_id',
        'recipient_type',
        'status',
        'sent_at',
        'delivered_at',
        'opened_at',
        'clicked_at',
        'error_message',
        'message_id', // Store external message ID from WhatsApp API
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'opened_at' => 'datetime',
        'clicked_at' => 'datetime',
    ];

    /**
     * Get the communication this recipient belongs to.
     */
    public function communication(): BelongsTo
    {
        return $this->belongsTo(Communication::class);
    }

    /**
     * Get the recipient model (Customer or Employee).
     */
    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }
}

