<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueInvoiceRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Support\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function store(IssueInvoiceRequest $request, Order $order, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->issue($order, $request->user(), $request->validated(), $request);

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Factura {$invoice->number} emitida correctamente.");
    }

    public function void(Request $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        Gate::authorize('void', $invoice);

        $order = $invoice->order;
        $invoiceService->void($invoice, $request->user(), $request);

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Factura {$invoice->number} anulada.");
    }

    public function print(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['order.book', 'order.user', 'order.items', 'payments.receipt']);

        return view('pdf.invoice', [
            'invoice' => $invoice,
            'order' => $invoice->order,
        ]);
    }
}
