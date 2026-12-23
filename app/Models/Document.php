<?php

namespace App\Models;

use App\Enums\DocumentDirection;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'type',
        'direction',
        'status',
        'version',
        'storage_path',
        'original_filename',
        'mime',
        'size_bytes',
        'checksum_sha256',
        'uploaded_by',
        'client_visible',
        'retention_until',
        'legal_hold',
        'superseded_by_id',
        'reviewed_by',
        'reviewed_at',
        'notes',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'direction' => 'inbound',
        'status' => 'received',
        'version' => 1,
        'client_visible' => true,
        'legal_hold' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'direction' => DocumentDirection::class,
            'status' => DocumentStatus::class,
            'version' => 'integer',
            'size_bytes' => 'integer',
            'client_visible' => 'boolean',
            'retention_until' => 'date',
            'legal_hold' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function superseding(): HasMany
    {
        return $this->hasMany(self::class, 'superseded_by_id');
    }

    /**
     * @return MorphMany<AuditEvent, $this>
     */
    public function auditEvents(): MorphMany
    {
        return $this->morphMany(AuditEvent::class, 'subject');
    }
}
