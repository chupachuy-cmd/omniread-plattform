<?php

namespace Database\Factories;

use App\Enums\QuoteStatus;
use App\Models\Order;
use App\Models\Quote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quote>
 */
class QuoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'number' => 'COT-'.now()->format('Y').'-'.fake()->unique()->numerify('######'),
            'version' => 1,
            'status' => QuoteStatus::Issued,
            'valid_until' => now()->addDays(7)->toDateString(),
            'issued_at' => now(),
            'accepted_at' => null,
            'snapshot' => [],
            'notes' => null,
        ];
    }
}
