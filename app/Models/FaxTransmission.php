<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FaxTransmission extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'faxable_type',
        'faxable_id',
        'provider',
        'mode',
        'recipient_name',
        'recipient_fax',
        'job_id',
        'status',
        'status_detail',
        'page_count',
        'sent_by_user_id',
        'sent_at',
        'completed_at',
        'response_payload',
        'webhook_payload',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'completed_at' => 'datetime',
            'response_payload' => 'array',
            'webhook_payload' => 'array',
        ];
    }

    public function faxable(): MorphTo
    {
        return $this->morphTo();
    }

    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    /**
     * Format a stored 10-digit fax number as (XXX) XXX-XXXX.
     */
    public function getFormattedRecipientFaxAttribute(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->recipient_fax);
        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 4));
        }

        return (string) $this->recipient_fax;
    }

    /**
     * Human-readable order type label.
     */
    public function getOrderTypeLabelAttribute(): string
    {
        return $this->faxable_type === Prescription::class ? 'Prescription' : 'Lab Order';
    }
}
