<?php

namespace App\Models;

use Database\Factories\DeliverableFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deliverable extends Model
{
    /** @use HasFactory<DeliverableFactory> */
    use HasFactory;

    public const TYPE_EPUB_FILE = 'epub_file';

    public const TYPE_AUDIT_REPORT_HTML = 'audit_report_html';

    public const TYPE_AUDIT_PDF = 'audit_pdf';

    public const TYPE_ONIX_XML = 'onix_xml';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_EPUB_FILE,
        self::TYPE_AUDIT_REPORT_HTML,
        self::TYPE_AUDIT_PDF,
        self::TYPE_ONIX_XML,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'title',
        'type',
        'storage_path',
        'client_downloaded',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'client_downloaded' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_downloaded' => 'boolean',
        ];
    }

    /**
     * The book project this deliverable belongs to.
     *
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
