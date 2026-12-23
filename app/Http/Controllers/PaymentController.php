<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordPaymentRequest;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Support\PaymentRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function store(RecordPaymentRequest $request, Invoice $invoice, PaymentRecorder $paymentRecorder): RedirectResponse
    {
        $payment = $paymentRecorder->record($invoice, $request->user(), $request->validated(), $request);

        return redirect()
            ->route('orders.show', $invoice->order_id)
            ->with('status', "Pago registrado. Recibo {$payment->receipt?->number} generado.");
    }

    public function receipt(Request $request, Receipt $receipt): View
    {
        Gate::authorize('view', $receipt);

        $receipt->load(['payment.invoice.order.book', 'payment.invoice.order.user']);

        return view('pdf.receipt', [
            'receipt' => $receipt,
            'payment' => $receipt->payment,
            'invoice' => $receipt->payment->invoice,
            'order' => $receipt->payment->invoice->order,
        ]);
    }
}
