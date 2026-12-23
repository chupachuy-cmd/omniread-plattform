<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BookFile>
 */
class BookFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'file_type' => BookFile::TYPE_MANUSCRIPT_ORIGINAL,
            'original_filename' => 'manuscrito.docx',
            'storage_path' => 'books/1/manuscript_original/'.Str::uuid()->toString().'.docx',
            'file_size_bytes' => fake()->numberBetween(10240, 5242880),
        ];
    }
}
