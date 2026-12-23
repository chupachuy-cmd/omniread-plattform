<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Deliverable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Deliverable>
 */
class DeliverableFactory extends Factory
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
            'title' => 'EPUB 3 Accesible Final',
            'type' => Deliverable::TYPE_EPUB_FILE,
            'storage_path' => 'deliverables/1/'.Str::uuid()->toString().'.epub',
            'client_downloaded' => false,
        ];
    }
}
