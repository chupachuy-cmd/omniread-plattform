<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPrice = 150000;

        return [
            'order_id' => Order::factory(),
            'service_type' => Book::SERVICE_EPUB_SIMPLE,
            'description' => fake()->sentence(4),
            'quantity' => 1,
            'unit_price_cents' => $unitPrice,
            'total_cents' => $unitPrice,
            'position' => 0,
        ];
    }
}
