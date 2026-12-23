<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceNumberingTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_numbers_are_sequential(): void
    {
        $admin = User::factory()->admin()->create();
        $firstOrder = $this->acceptedOrder();
        $secondOrder = $this->acceptedOrder();

        $this->actingAs($admin)->post(route('invoices.store', $firstOrder))->assertRedirect();
        $this->actingAs($admin)->post(route('invoices.store', $secondOrder))->assertRedirect();

        $year = now()->format('Y');
        $invoices = Invoice::query()->orderBy('id')->get();

        $this->assertCount(2, $invoices);
        $this->assertSame("FAC-{$year}-000001", $invoices[0]->number);
        $this->assertSame("FAC-{$year}-000002", $invoices[1]->number);
        $this->assertSame(OrderStatus::Invoiced, $firstOrder->refresh()->status);
    }

    public function test_order_cannot_be_invoiced_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->acceptedOrder();

        $this->actingAs($admin)->post(route('invoices.store', $order))->assertRedirect();
        $this->actingAs($admin)
            ->post(route('invoices.store', $order))
            ->assertSessionHasErrors('order');

        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_invoice_with_payments_cannot_be_voided(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->acceptedOrder();
        $invoice = Invoice::factory()->create([
            'order_id' => $order->id,
            'status' => InvoiceStatus::PartiallyPaid,
            'amount_paid_cents' => 50000,
        ]);

        $this->actingAs($admin)
            ->post(route('invoices.void', $invoice))
            ->assertSessionHasErrors('invoice');

        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->refresh()->status);
    }

    private function acceptedOrder(): Order
    {
        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();

        return Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $client->id,
            'status' => OrderStatus::Accepted,
            'subtotal_cents' => 150000,
            'total_cents' => 150000,
        ]);
    }
}
