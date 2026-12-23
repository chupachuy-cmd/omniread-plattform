<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount_cents' => 150000,
            'currency' => 'MXN',
            'method' => PaymentMethod::BankTransfer,
            'status' => PaymentStatus::Confirmed,
            'reference' => fake()->optional()->bothify('REF-####'),
            'received_at' => now()->toDateString(),
            'recorded_by' => null,
            'confirmed_at' => now(),
            'confirmed_by' => null,
            'idempotency_key' => (string) Str::uuid(),
            'notes' => null,
        ];
    }
}
