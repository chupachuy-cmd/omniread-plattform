<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'number' => 'FAC-'.now()->format('Y').'-'.fake()->unique()->numerify('######'),
            'status' => InvoiceStatus::Issued,
            'currency' => 'MXN',
            'subtotal_cents' => 150000,
            'tax_total_cents' => 0,
            'total_cents' => 150000,
            'amount_paid_cents' => 0,
            'issued_at' => now(),
            'due_at' => now()->addDays(15)->toDateString(),
            'voided_at' => null,
            'notes' => null,
        ];
    }
}
