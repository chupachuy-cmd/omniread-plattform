<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Models\Book;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_billing_dashboard_and_order_page(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->order();

        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('orders.show', $order))->assertOk();
    }

    public function test_owner_can_view_order_quote_invoice_and_receipt_pages(): void
    {
        $client = User::factory()->authorSimple()->create();
        $order = $this->order($client);

        $invoice = Invoice::factory()->create([
            'order_id' => $order->id,
            'status' => InvoiceStatus::Paid,
            'amount_paid_cents' => 150000,
        ]);
        $payment = Payment::factory()->create(['invoice_id' => $invoice->id]);
        $receipt = Receipt::factory()->create(['payment_id' => $payment->id]);

        $this->actingAs($client)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($client)->get(route('orders.quote.print', $order))->assertOk();
        $this->actingAs($client)->get(route('invoices.print', $invoice))->assertOk();
        $this->actingAs($client)->get(route('receipts.show', $receipt))->assertOk();
    }

    public function test_other_clients_cannot_view_the_order(): void
    {
        $owner = User::factory()->authorSimple()->create();
        $intruder = User::factory()->authorSimple()->create();
        $order = $this->order($owner);

        $this->actingAs($intruder)->get(route('orders.show', $order))->assertForbidden();
    }

    public function test_admin_can_open_the_quote_creation_form(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();

        $this->actingAs($admin)->get(route('orders.create', $book))->assertOk();
    }

    private function order(?User $client = null): Order
    {
        $client ??= User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();

        $order = Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $client->id,
            'status' => OrderStatus::Quoted,
            'subtotal_cents' => 150000,
            'total_cents' => 150000,
        ]);

        Quote::factory()->create([
            'order_id' => $order->id,
            'status' => QuoteStatus::Issued,
        ]);

        return $order;
    }
}
