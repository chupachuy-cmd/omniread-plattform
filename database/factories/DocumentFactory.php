<?php

namespace Database\Factories;

use App\Enums\DocumentDirection;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'documentable_type' => Order::class,
            'documentable_id' => Order::factory(),
            'type' => DocumentType::PaymentProof,
            'direction' => DocumentDirection::Inbound,
            'status' => DocumentStatus::Received,
            'version' => 1,
            'storage_path' => 'commercial/orders/1/documents/payment_proof/test.pdf',
            'original_filename' => 'test.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => 2048,
            'checksum_sha256' => str_repeat('a', 64),
            'uploaded_by' => User::factory(),
            'client_visible' => true,
            'retention_until' => null,
            'legal_hold' => false,
            'notes' => null,
        ];
    }
}
