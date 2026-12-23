<?php

namespace App\Models;

use Database\Factories\BookFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookFile extends Model
{
    /** @use HasFactory<BookFileFactory> */
    use HasFactory;

    public const TYPE_MANUSCRIPT_ORIGINAL = 'manuscript_original';

    public const TYPE_IMAGE_ASSETS = 'image_assets';

    public const TYPE_REFERENCE_DOC = 'reference_doc';

    /**
     * @var list<string>
     */
    public const FILE_TYPES = [
        self::TYPE_MANUSCRIPT_ORIGINAL,
        self::TYPE_IMAGE_ASSETS,
        self::TYPE_REFERENCE_DOC,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'file_type',
        'original_filename',
        'storage_path',
        'file_size_bytes',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'file_type' => self::TYPE_MANUSCRIPT_ORIGINAL,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
        ];
    }

    /**
     * The book project this file belongs to.
     *
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
