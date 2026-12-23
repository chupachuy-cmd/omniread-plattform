<?php

namespace App\Models;

use Database\Factories\AuditEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditEvent extends Model
{
    /** @use HasFactory<AuditEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const ACTION_ORDER_CREATED = 'order_created';

    public const ACTION_QUOTE_ISSUED = 'quote_issued';

    public const ACTION_QUOTE_ACCEPTED = 'quote_accepted';

    public const ACTION_INVOICE_ISSUED = 'invoice_issued';

    public const ACTION_INVOICE_VOIDED = 'invoice_voided';

    public const ACTION_PAYMENT_RECORDED = 'payment_recorded';

    public const ACTION_RECEIPT_ISSUED = 'receipt_issued';

    public const ACTION_DOCUMENT_UPLOADED = 'document_uploaded';

    public const ACTION_DOCUMENT_REVIEWED = 'document_reviewed';

    public const ACTION_DOCUMENT_DOWNLOADED = 'document_downloaded';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject_type',
        'subject_id',
        'actor_id',
        'action',
        'properties',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
