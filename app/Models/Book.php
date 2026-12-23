<?php

namespace App\Models;

use App\Enums\BookStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    public const SERVICE_EPUB_SIMPLE = 'epub_simple';

    public const SERVICE_ACADEMIC_COMPLEX = 'academic_complex';

    public const SERVICE_REMEDIATION_ONLY = 'remediation_only';

    public const SERVICE_AUDIT_REPORT = 'audit_report';

    /**
     * @var list<string>
     */
    public const SERVICE_TYPES = [
        self::SERVICE_EPUB_SIMPLE,
        self::SERVICE_ACADEMIC_COMPLEX,
        self::SERVICE_REMEDIATION_ONLY,
        self::SERVICE_AUDIT_REPORT,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'editorial_profile_id',
        'title',
        'author',
        'isbn',
        'doi',
        'language',
        'service_type',
        'status',
        'client_notes',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'language' => 'es',
        'service_type' => self::SERVICE_EPUB_SIMPLE,
        'status' => BookStatus::Submitted->value,
    ];

    /**
     * The client who submitted this book project.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Optional editorial guidelines linked to this book.
     *
     * @return BelongsTo<EditorialProfile, $this>
     */
    public function editorialProfile(): BelongsTo
    {
        return $this->belongsTo(EditorialProfile::class);
    }

    /**
     * Source files uploaded for this book.
     *
     * @return HasMany<BookFile, $this>
     */
    public function bookFiles(): HasMany
    {
        return $this->hasMany(BookFile::class);
    }

    /**
     * Protected final deliverables produced by OmniRead Studio.
     *
     * @return HasMany<Deliverable, $this>
     */
    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class);
    }

    /**
     * Append-only activity history for this book.
     *
     * @return HasMany<BookActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(BookActivity::class);
    }

    /**
     * Commercial order associated with this book project.
     *
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /**
     * Resolve the stored status as a BookStatus enum.
     */
    public function statusEnum(): BookStatus
    {
        return BookStatus::from($this->status);
    }

    /**
     * Determine whether the final deliverables are released to clients.
     */
    public function areDeliverablesReleased(): bool
    {
        return $this->statusEnum()->releasesDeliverables();
    }
}
