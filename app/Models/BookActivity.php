<?php

namespace App\Models;

use App\Enums\BookStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookActivity extends Model
{
    public const ACTION_BOOK_CREATED = 'book_created';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_DELIVERABLE_UPLOADED = 'deliverable_uploaded';

    public const ACTION_DELIVERABLE_DOWNLOADED = 'deliverable_downloaded';

    public const ACTION_SOURCE_FILE_DOWNLOADED = 'source_file_downloaded';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'properties',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    /**
     * The book this activity belongs to.
     *
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * The user who performed the activity, when known.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Human-readable activity description.
     */
    public function description(): string
    {
        return match ($this->action) {
            self::ACTION_BOOK_CREATED => 'Proyecto creado',
            self::ACTION_STATUS_CHANGED => 'Estado de producción actualizado',
            self::ACTION_DELIVERABLE_UPLOADED => 'Entregable publicado',
            self::ACTION_DELIVERABLE_DOWNLOADED => 'Entregable descargado',
            self::ACTION_SOURCE_FILE_DOWNLOADED => 'Archivo fuente descargado',
            default => $this->action,
        };
    }

    /**
     * Optional detail for the activity, derived from its properties.
     */
    public function detail(): ?string
    {
        $properties = $this->properties ?? [];

        return match ($this->action) {
            self::ACTION_STATUS_CHANGED => sprintf(
                '%s → %s',
                $this->statusLabel($properties['from'] ?? null),
                $this->statusLabel($properties['to'] ?? null),
            ),
            self::ACTION_DELIVERABLE_UPLOADED,
            self::ACTION_DELIVERABLE_DOWNLOADED => $properties['title'] ?? null,
            self::ACTION_SOURCE_FILE_DOWNLOADED => $properties['original_filename'] ?? null,
            default => null,
        };
    }

    private function statusLabel(mixed $value): string
    {
        if (! is_string($value)) {
            return '—';
        }

        return BookStatus::tryFrom($value)?->label() ?? $value;
    }
}
