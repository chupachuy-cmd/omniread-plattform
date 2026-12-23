<x-layouts.app :title="'Orden ' . ($order->number ?? '#'.$order->id)" max-width="max-w-6xl">
    @php
        $latestQuote = $order->quotes->sortByDesc('version')->first();
        $activeInvoice = $order->invoices->first(fn ($invoice) => $invoice->status->acceptsPayments());
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-indigo-700 underline-offset-2 hover:underline">
                ← Volver a facturación
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Orden {{ $order->number ?? '#'.$order->id }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Proyecto:
                <a href="{{ route('books.show', $order->book) }}" class="font-semibold text-indigo-700 underline-offset-2 hover:underline">
                    {{ $order->book?->title ?? '—' }}
                </a>
                @if ($isAdmin)
                    · Cliente: {{ $order->user?->name }} ({{ $order->user?->organization_name ?? $order->user?->email }})
                @endif
            </p>
        </div>
        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $order->status->badgeClasses() }}">
            {{ $order->status->label() }}
        </span>
    </div>

    {{-- Resumen --}}
    <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="mb-4 border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900">Conceptos</h2>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
                <tr>
                    <th scope="col" class="py-2 pr-4">Descripción</th>
                    <th scope="col" class="py-2 pr-4 text-right">Cant.</th>
                    <th scope="col" class="py-2 pr-4 text-right">Precio unitario</th>
                    <th scope="col" class="py-2 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="py-2 pr-4 text-slate-900">{{ $item->description }}</td>
                        <td class="py-2 pr-4 text-right text-slate-700">{{ $item->quantity }}</td>
                        <td class="py-2 pr-4 text-right text-slate-700">{{ \App\Support\Money::format($item->unit_price_cents, $order->currency) }}</td>
                        <td class="py-2 text-right font-medium text-slate-900">{{ \App\Support\Money::format($item->total_cents, $order->currency) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="text-sm">
                <tr>
                    <td colspan="3" class="pt-3 text-right text-slate-600">Subtotal</td>
                    <td class="pt-3 text-right font-medium text-slate-900">{{ \App\Support\Money::format($order->subtotal_cents, $order->currency) }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-right text-slate-600">Impuestos</td>
                    <td class="text-right font-medium text-slate-900">{{ \App\Support\Money::format($order->tax_total_cents, $order->currency) }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="pt-2 text-right font-semibold text-slate-900">Total</td>
                    <td class="pt-2 text-right text-base font-bold text-slate-900">{{ \App\Support\Money::format($order->total_cents, $order->currency) }}</td>
                </tr>
            </tfoot>
        </table>
        @if ($order->notes)
            <p class="mt-4 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm text-slate-800">{{ $order->notes }}</p>
        @endif
    </section>

    {{-- Cotización --}}
    <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <h2 class="text-lg font-semibold text-slate-900">Cotización</h2>
            @if ($isAdmin && $order->status === \App\Enums\OrderStatus::Accepted)
                <form action="{{ route('invoices.store', $order) }}" method="POST" class="flex items-end gap-2">
                    @csrf
                    <div class="flex flex-col gap-1">
                        <label for="invoice-due-at" class="text-xs font-semibold text-slate-700">Vence el</label>
                        <input
                            type="date"
                            id="invoice-due-at"
                            name="due_at"
                            value="{{ now()->addDays((int) config('billing.invoice_due_days'))->toDateString() }}"
                            class="min-h-10 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                        >
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-10 items-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                    >
                        Emitir factura
                    </button>
                </form>
            @endif
        </div>

        @if ($latestQuote === null)
            <p class="text-sm text-slate-600">Sin cotización emitida.</p>
        @else
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-col gap-1 text-sm">
                    <p class="font-semibold text-slate-900">{{ $latestQuote->number }} · v{{ $latestQuote->version }}</p>
                    <p class="text-slate-600">
                        Estado:
                        <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $latestQuote->status->badgeClasses() }}">{{ $latestQuote->status->label() }}</span>
                    </p>
                    @if ($latestQuote->valid_until)
                        <p class="text-slate-600">Vigente hasta {{ $latestQuote->valid_until->format('d/m/Y') }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('orders.quote.print', $order) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                        Ver / imprimir
                    </a>
                    @if (! $isAdmin && $latestQuote->isAcceptable())
                        <form action="{{ route('orders.quote.accept', $order) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-10 items-center rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-emerald-950"
                            >
                                Aceptar cotización
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            @error('quote')
                <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        @endif
    </section>

    {{-- Facturas y pagos --}}
    <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="mb-4 border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900">Facturas y pagos</h2>

        @if ($order->invoices->isEmpty())
            <p class="text-sm text-slate-600">Aún no hay facturas emitidas.</p>
        @else
            <div class="flex flex-col gap-5">
                @foreach ($order->invoices->sortByDesc('id') as $invoice)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-col gap-1 text-sm">
                                <p class="font-semibold text-slate-900">{{ $invoice->number }}</p>
                                <p class="text-slate-600">
                                    Estado:
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $invoice->status->badgeClasses() }}">{{ $invoice->status->label() }}</span>
                                    · Total {{ \App\Support\Money::format($invoice->total_cents, $invoice->currency) }}
                                    · Pagado {{ \App\Support\Money::format($invoice->amount_paid_cents, $invoice->currency) }}
                                </p>
                                @if ($invoice->due_at)
                                    <p class="text-xs text-slate-600">Vence el {{ $invoice->due_at->format('d/m/Y') }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('invoices.print', $invoice) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    Ver / imprimir
                                </a>
                                @if ($isAdmin && $invoice->amount_paid_cents === 0 && $invoice->status === \App\Enums\InvoiceStatus::Issued)
                                    <form action="{{ route('invoices.void', $invoice) }}" method="POST" onsubmit="return confirm('¿Anular esta factura?');">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-xs font-semibold text-rose-800 transition hover:bg-rose-50 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-rose-800"
                                        >
                                            Anular
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if ($invoice->payments->isNotEmpty())
                            <ul class="mt-4 flex flex-col gap-2 border-t border-slate-200 pt-3">
                                @foreach ($invoice->payments as $payment)
                                    <li class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-700">
                                        <span>
                                            {{ \App\Support\Money::format($payment->amount_cents, $payment->currency) }}
                                            · {{ $payment->method->label() }}
                                            · {{ $payment->received_at?->format('d/m/Y') }}
                                            @if ($payment->reference)
                                                · Ref. {{ $payment->reference }}
                                            @endif
                                        </span>
                                        @if ($payment->receipt)
                                            <a href="{{ route('receipts.show', $payment->receipt) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-700 underline-offset-2 hover:underline">
                                                Recibo {{ $payment->receipt->number }}
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($isAdmin && $invoice->status->acceptsPayments())
                            <form action="{{ route('payments.store', $invoice) }}" method="POST" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-200 pt-4 sm:grid-cols-2">
                                @csrf
                                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">

                                <div class="flex flex-col gap-1">
                                    <label for="payment-amount-{{ $invoice->id }}" class="text-xs font-semibold text-slate-800">Monto ({{ $invoice->currency }})</label>
                                    <input
                                        type="number"
                                        id="payment-amount-{{ $invoice->id }}"
                                        name="amount"
                                        value="{{ old('amount', number_format($invoice->remainingCents() / 100, 2, '.', '')) }}"
                                        min="0.01"
                                        step="0.01"
                                        required
                                        class="min-h-10 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                    >
                                </div>

                                <div class="flex flex-col gap-1">
                                    <label for="payment-method-{{ $invoice->id }}" class="text-xs font-semibold text-slate-800">Método</label>
                                    <select
                                        id="payment-method-{{ $invoice->id }}"
                                        name="method"
                                        class="min-h-10 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                    >
                                        @foreach (\App\Enums\PaymentMethod::options() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="flex flex-col gap-1">
                                    <label for="payment-received-{{ $invoice->id }}" class="text-xs font-semibold text-slate-800">Fecha de recepción</label>
                                    <input
                                        type="date"
                                        id="payment-received-{{ $invoice->id }}"
                                        name="received_at"
                                        value="{{ old('received_at', now()->toDateString()) }}"
                                        required
                                        class="min-h-10 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                    >
                                </div>

                                <div class="flex flex-col gap-1">
                                    <label for="payment-reference-{{ $invoice->id }}" class="text-xs font-semibold text-slate-800">Referencia (opcional)</label>
                                    <input
                                        type="text"
                                        id="payment-reference-{{ $invoice->id }}"
                                        name="reference"
                                        value="{{ old('reference') }}"
                                        maxlength="128"
                                        class="min-h-10 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                    >
                                </div>

                                <div class="sm:col-span-2">
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-10 items-center rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-emerald-950"
                                    >
                                        Registrar pago
                                    </button>
                                </div>
                            </form>
                            @error('amount')
                                <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                            @error('idempotency_key')
                                <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                            @error('invoice')
                                <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Documentos comerciales --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-4 border-b border-slate-100 pb-3">
            <h2 class="text-lg font-semibold text-slate-900">Documentos comerciales</h2>
            <p class="mt-1 text-sm text-slate-600">Comprobantes de pago, órdenes de compra y otros documentos recibidos del cliente.</p>
        </div>

        @if ($order->documents->isEmpty())
            <p class="text-sm text-slate-600">Sin documentos recibidos.</p>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($order->documents as $document)
                    <li class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $document->original_filename }} <span class="text-xs font-normal text-slate-500">v{{ $document->version }}</span></p>
                                <p class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                    <span class="rounded-md border border-slate-300 bg-white px-2 py-0.5 font-medium text-slate-700">{{ $document->type->label() }}</span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $document->status->badgeClasses() }}">{{ $document->status->label() }}</span>
                                    · Subido por {{ $document->uploader?->name ?? 'Sistema' }}
                                </p>
                            </div>
                            <a
                                href="{{ route('documents.download', $document) }}"
                                class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >
                                Descargar
                            </a>
                        </div>

                        @if ($isAdmin && in_array($document->status, [\App\Enums\DocumentStatus::Received, \App\Enums\DocumentStatus::UnderReview], true))
                            <form action="{{ route('documents.review', $document) }}" method="POST" class="flex flex-wrap items-end gap-2 border-t border-slate-200 pt-3">
                                @csrf
                                <div class="flex flex-col gap-1">
                                    <label for="doc-status-{{ $document->id }}" class="text-xs font-semibold text-slate-800">Revisión</label>
                                    <select id="doc-status-{{ $document->id }}" name="status" class="min-h-9 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-xs text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
                                        <option value="accepted">Aceptado</option>
                                        <option value="rejected">Rechazado</option>
                                    </select>
                                </div>
                                <div class="flex flex-1 flex-col gap-1">
                                    <label for="doc-notes-{{ $document->id }}" class="text-xs font-semibold text-slate-800">Notas (opcional)</label>
                                    <input type="text" id="doc-notes-{{ $document->id }}" name="notes" maxlength="2000" class="min-h-9 w-full rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-xs text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
                                </div>
                                <button type="submit" class="inline-flex min-h-9 items-center rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950">
                                    Guardar revisión
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('documents.store', $order) }}" method="POST" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 gap-3 border-t border-slate-200 pt-5 sm:grid-cols-2">
            @csrf
            <div class="flex flex-col gap-1">
                <label for="document-type" class="text-xs font-semibold text-slate-800">Tipo de documento</label>
                <select id="document-type" name="type" class="min-h-10 rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
                    @foreach (\App\Enums\DocumentType::inboundOptions() as $value => $label)
                        <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="document-file" class="text-xs font-semibold text-slate-800">Archivo</label>
                <input
                    type="file"
                    id="document-file"
                    name="file"
                    required
                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.xml,.zip"
                    class="min-h-10 w-full rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-xs text-slate-800 file:mr-2 file:rounded-md file:border-0 file:bg-indigo-100 file:px-2.5 file:py-1 file:font-semibold file:text-indigo-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                @error('file')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1 sm:col-span-2">
                <label for="document-notes" class="text-xs font-semibold text-slate-800">Notas (opcional)</label>
                <input type="text" id="document-notes" name="notes" maxlength="2000" class="min-h-10 w-full rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="inline-flex min-h-10 items-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950">
                    Subir documento
                </button>
            </div>
        </form>
    </section>
</x-layouts.app>
