<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Mail\QuoteIssued;
use App\Models\Book;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_issue_a_quote_for_a_book(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();

        $response = $this->actingAs($admin)->post(route('orders.store', $book), [
            'items' => [
                ['description' => 'Producción EPUB 3', 'quantity' => 1, 'unit_price' => '1500.00'],
            ],
            'tax_total' => '0',
            'valid_until' => now()->addDays(7)->toDateString(),
        ]);

        $response->assertRedirect();

        $order = $book->refresh()->order;
        $this->assertNotNull($order);
        $this->assertSame(OrderStatus::Quoted, $order->status);
        $this->assertSame(150000, $order->total_cents);

        $quote = $order->latestQuote;
        $this->assertNotNull($quote);
        $this->assertSame(QuoteStatus::Issued, $quote->status);
        $this->assertStringStartsWith('COT-', $quote->number);

        Mail::assertSent(QuoteIssued::class);
    }

    public function test_client_cannot_create_an_order(): void
    {
        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();

        $this->actingAs($client)
            ->post(route('orders.store', $book), [
                'items' => [
                    ['description' => 'Intento', 'quantity' => 1, 'unit_price' => '10.00'],
                ],
            ])
            ->assertForbidden();
    }

    public function test_owner_can_accept_a_valid_quote(): void
    {
        Mail::fake();

        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();
        $order = Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $client->id,
            'status' => OrderStatus::Quoted,
        ]);
        $quote = Quote::factory()->create([
            'order_id' => $order->id,
            'status' => QuoteStatus::Issued,
            'valid_until' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($client)
            ->post(route('orders.quote.accept', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(QuoteStatus::Accepted, $quote->refresh()->status);
        $this->assertSame(OrderStatus::Accepted, $order->refresh()->status);
    }

    public function test_non_owner_cannot_accept_a_quote(): void
    {
        $owner = User::factory()->authorSimple()->create();
        $intruder = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create();
        $order = Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $owner->id,
            'status' => OrderStatus::Quoted,
        ]);
        Quote::factory()->create(['order_id' => $order->id]);

        $this->actingAs($intruder)
            ->post(route('orders.quote.accept', $order))
            ->assertForbidden();
    }

    public function test_expired_quote_cannot_be_accepted(): void
    {
        $client = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($client)->create();
        $order = Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $client->id,
            'status' => OrderStatus::Quoted,
        ]);
        Quote::factory()->create([
            'order_id' => $order->id,
            'status' => QuoteStatus::Issued,
            'valid_until' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($client)
            ->post(route('orders.quote.accept', $order))
            ->assertSessionHasErrors('quote');

        $this->assertSame(QuoteStatus::Issued, $order->latestQuote?->status);
    }

    public function test_clients_only_see_their_own_orders(): void
    {
        $first = User::factory()->authorSimple()->create();
        $second = User::factory()->authorSimple()->create();

        $firstBook = Book::factory()->for($first)->create(['title' => 'Libro del primero']);
        $secondBook = Book::factory()->for($second)->create(['title' => 'Libro del segundo']);

        Order::factory()->create(['book_id' => $firstBook->id, 'user_id' => $first->id]);
        Order::factory()->create(['book_id' => $secondBook->id, 'user_id' => $second->id]);

        $this->actingAs($first)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Libro del primero')
            ->assertDontSee('Libro del segundo');
    }
}
