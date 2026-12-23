<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\PaymentRecorded;
use App\Models\Book;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentRecordingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_records_full_payment_and_generates_receipt(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $invoice = $this->issuedInvoice(150000);

        $this->actingAs($admin)
            ->post(route('payments.store', $invoice), [
                'amount' => '1500.00',
                'method' => 'bank_transfer',
                'reference' => 'SPEI-123',
                'received_at' => now()->toDateString(),
                'idempotency_key' => 'payment-key-1',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(150000, $invoice->amount_paid_cents);
        $this->assertSame(OrderStatus::Paid, $invoice->order->status);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Confirmed, $payment->status);
        $this->assertNotNull($payment->receipt);
        $this->assertStringStartsWith('REC-', $payment->receipt->number);

        Mail::assertSent(PaymentRecorded::class);
    }

    public function test_duplicate_idempotency_key_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = $this->issuedInvoice(150000);

        $payload = [
            'amount' => '1500.00',
            'method' => 'bank_transfer',
            'received_at' => now()->toDateString(),
            'idempotency_key' => 'repeated-key',
        ];

        $this->actingAs($admin)->post(route('payments.store', $invoice), $payload)->assertRedirect();
        $this->actingAs($admin)
            ->post(route('payments.store', $invoice), $payload)
            ->assertSessionHasErrors('idempotency_key');

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_overpayment_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = $this->issuedInvoice(100000);

        $this->actingAs($admin)
            ->post(route('payments.store', $invoice), [
                'amount' => '2000.00',
                'method' => 'cash',
                'received_at' => now()->toDateString(),
                'idempotency_key' => 'overpay-key',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_partial_payment_marks_invoice_and_order_partially_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = $this->issuedInvoice(100000);

        $this->actingAs($admin)
            ->post(route('payments.store', $invoice), [
                'amount' => '400.00',
                'method' => 'bank_transfer',
                'received_at' => now()->toDateString(),
                'idempotency_key' => 'partial-key',
            ])
            ->assertRedirect();

        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->refresh()->status);
        $this->assertSame(OrderStatus::PartiallyPaid, $invoice->order->status);
    }

    public function test_non_admin_cannot_record_payment(): void
    {
        $invoice = $this->issuedInvoice(100000);
        $client = $invoice->order->user;

        $this->actingAs($client)
            ->post(route('payments.store', $invoice), [
                'amount' => '100.00',
                'method' => 'cash',
                'received_at' => now()->toDateString(),
                'idempotency_key' => 'client-key',
            ])
            ->assertForbidden();
    }

    private function issuedInvoice(int $totalCents): Invoice
    {
        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();
        $order = Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $client->id,
            'status' => OrderStatus::Invoiced,
            'subtotal_cents' => $totalCents,
            'total_cents' => $totalCents,
        ]);

        return Invoice::factory()->create([
            'order_id' => $order->id,
            'status' => InvoiceStatus::Issued,
            'subtotal_cents' => $totalCents,
            'total_cents' => $totalCents,
            'amount_paid_cents' => 0,
        ]);
    }
}
