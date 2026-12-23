<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'user_id' => User::factory(),
            'number' => 'ORD-'.now()->format('Y').'-'.fake()->unique()->numerify('######'),
            'status' => OrderStatus::Draft,
            'currency' => 'MXN',
            'subtotal_cents' => 0,
            'tax_total_cents' => 0,
            'total_cents' => 0,
            'notes' => null,
        ];
    }
}
