<?php

namespace Database\Factories;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'editorial_profile_id' => null,
            'title' => fake()->sentence(4),
            'author' => fake()->name(),
            'isbn' => fake()->isbn13(),
            'doi' => null,
            'language' => 'es',
            'service_type' => Book::SERVICE_EPUB_SIMPLE,
            'status' => BookStatus::Submitted->value,
            'client_notes' => fake()->optional()->sentence(),
        ];
    }
}
