<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptQuoteRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Support\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {        /** @var User $user */
        $user = $request->user();

        $query = Order::query()
            ->with(['book:id,title,author,status', 'user:id,name,email,organization_name', 'latestQuote', 'latestInvoice'])
            ->latest();

        if (! $user->isAdmin()) {
            $query->whereBelongsTo($user);
        }

        return view('orders.index', [
            'orders' => $query->paginate(15)->withQueryString(),
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function create(Request $request, Book $book): View|RedirectResponse
    {
        if (! ($request->user()?->isAdmin() ?? false)) {
            abort(403);
        }

        $existing = $book->order;

        if ($existing !== null) {
            return redirect()->route('orders.show', $existing);
        }

        return view('orders.create', [
            'book' => $book,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'book:id,title,author,status',
            'user:id,name,email,organization_name',
            'items',
            'quotes',
            'invoices.payments.receipt',
            'documents' => fn ($query) => $query->with('uploader:id,name')->latest(),
        ]);

        return view('orders.show', [
            'order' => $order,
            'isAdmin' => $request->user()->isAdmin(),
        ]);
    }

    public function store(StoreOrderRequest $request, Book $book, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->createQuoted(
            $book,
            $request->user(),
            $request->validated(),
            $request,
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Cotización emitida correctamente.');
    }

    public function acceptQuote(AcceptQuoteRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $orderService->acceptQuote($order, $request->user(), $request);

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Cotización aceptada. El equipo emitirá la factura correspondiente.');
    }

    public function printQuote(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['book', 'user', 'items', 'latestQuote']);

        abort_if($order->latestQuote === null, 404);

        return view('pdf.quote', [
            'order' => $order,
            'quote' => $order->latestQuote,
        ]);
    }
}
