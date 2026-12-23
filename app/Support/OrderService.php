<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Mail\QuoteIssued;
use App\Models\AuditEvent;
use App\Models\Book;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private NumberSequence $numberSequence,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createQuoted(Book $book, User $actor, array $data, ?Request $request = null): Order
    {
        if ($book->order()->exists()) {
            throw ValidationException::withMessages([
                'book' => 'Este proyecto ya tiene una orden comercial asociada.',
            ]);
        }

        $items = $this->normalizeItems($data['items'] ?? []);
        $taxTotalCents = Money::toCents($data['tax_total'] ?? 0);

        $order = DB::transaction(function () use ($book, $data, $items, $taxTotalCents): Order {
            $order = Order::query()->create([
                'book_id' => $book->id,
                'user_id' => $book->user_id,
                'number' => $this->numberSequence->next('order'),
                'status' => OrderStatus::Draft,
                'currency' => $data['currency'] ?? config('billing.currency'),
                'tax_total_cents' => $taxTotalCents,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $position => $item) {
                $order->items()->create([
                    'service_type' => $item['service_type'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price_cents' => $item['unit_price_cents'],
                    'total_cents' => $item['total_cents'],
                    'position' => $position,
                ]);
            }

            $order->recalculateTotals();
            $order->refresh();
            $order->load('items');

            $quote = Quote::query()->create([
                'order_id' => $order->id,
                'number' => $this->numberSequence->next('quote'),
                'version' => 1,
                'status' => QuoteStatus::Issued,
                'valid_until' => $data['valid_until'] ?? Carbon::now()->addDays(7)->toDateString(),
                'issued_at' => Carbon::now(),
                'notes' => $data['quote_notes'] ?? null,
                'snapshot' => $this->snapshot($order),
            ]);

            $order->update([
                'status' => OrderStatus::Quoted,
                'quoted_at' => Carbon::now(),
            ]);

            $order->setRelation('latestQuote', $quote);

            return $order;
        });

        $quote = $order->latestQuote;
        $order->loadMissing('user');

        $this->auditLogger->log($order, $actor, AuditEvent::ACTION_ORDER_CREATED, [
            'number' => $order->number,
            'total_cents' => $order->total_cents,
        ], $request);

        if ($quote !== null) {
            $this->auditLogger->log($quote, $actor, AuditEvent::ACTION_QUOTE_ISSUED, [
                'number' => $quote->number,
                'valid_until' => $quote->valid_until?->toDateString(),
            ], $request);
        }

        try {
            if ($order->user !== null) {
                Mail::to($order->user->email)->send(new QuoteIssued($order, $quote));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $order->load(['items', 'latestQuote', 'user', 'book']);
    }

    public function acceptQuote(Order $order, User $actor, ?Request $request = null): Quote
    {
        /** @var Quote|null $quote */
        $quote = $order->latestQuote;

        if ($quote === null || ! $quote->isAcceptable()) {
            throw ValidationException::withMessages([
                'quote' => 'La cotización no está vigente o ya no puede aceptarse.',
            ]);
        }

        DB::transaction(function () use ($order, $quote): void {
            $quote->update([
                'status' => QuoteStatus::Accepted,
                'accepted_at' => Carbon::now(),
            ]);

            $order->update([
                'status' => OrderStatus::Accepted,
                'accepted_at' => Carbon::now(),
            ]);
        });

        $this->auditLogger->log($quote, $actor, AuditEvent::ACTION_QUOTE_ACCEPTED, [
            'number' => $quote->number,
        ], $request);

        return $quote->refresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function normalizeItems(array $items): array
    {
        return array_map(function (array $item): array {
            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $unitPriceCents = Money::toCents($item['unit_price'] ?? 0);

            return [
                'description' => (string) $item['description'],
                'service_type' => $item['service_type'] ?? null,
                'quantity' => $quantity,
                'unit_price_cents' => $unitPriceCents,
                'total_cents' => $quantity * $unitPriceCents,
            ];
        }, array_values($items));
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Order $order): array
    {
        return [
            'number' => $order->number,
            'currency' => $order->currency,
            'subtotal_cents' => $order->subtotal_cents,
            'tax_total_cents' => $order->tax_total_cents,
            'total_cents' => $order->total_cents,
            'items' => $order->items->map(static fn ($item): array => [
                'description' => $item->description,
                'service_type' => $item->service_type,
                'quantity' => $item->quantity,
                'unit_price_cents' => $item->unit_price_cents,
                'total_cents' => $item->total_cents,
            ])->all(),
        ];
    }
}
