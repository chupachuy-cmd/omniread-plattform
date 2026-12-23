<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo {{ $receipt->number }} — OmniRead Studio</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 p-6 text-slate-900">
    <div class="mx-auto max-w-2xl">
        <div class="mb-4 flex justify-end">
            <button onclick="window.print()" class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white print:hidden">Imprimir / Guardar PDF</button>
        </div>

        <article class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <x-brand-logo class="h-14 w-auto" />
                    <p class="mt-2 text-sm text-slate-600">Recibo de pago</p>
                </div>
                <div class="text-right text-sm">
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Recibo</p>
                    <p class="text-lg font-bold">{{ $receipt->number }}</p>
                    <p class="text-slate-600">{{ $receipt->issued_at->format('d/m/Y') }}</p>
                </div>
            </header>

            <section class="grid grid-cols-1 gap-6 border-b border-slate-200 py-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Cliente</p>
                    <p class="font-semibold">{{ $order->user?->name }}</p>
                    <p class="text-sm text-slate-600">{{ $order->user?->organization_name }}</p>
                    <p class="text-sm text-slate-600">{{ $order->user?->email }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Proyecto</p>
                    <p class="font-semibold">{{ $order->book?->title }}</p>
                    <p class="text-sm text-slate-600">Factura {{ $invoice->number }}</p>
                </div>
            </section>

            <dl class="grid grid-cols-1 gap-4 py-6 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Monto recibido</dt>
                    <dd class="text-2xl font-bold">{{ \App\Support\Money::format($payment->amount_cents, $payment->currency) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Método</dt>
                    <dd class="font-semibold">{{ $payment->method->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Fecha de recepción</dt>
                    <dd>{{ $payment->received_at?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Referencia</dt>
                    <dd>{{ $payment->reference ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Estado</dt>
                    <dd>{{ $payment->status->value }}</dd>
                </div>
            </dl>

            <footer class="border-t border-slate-200 pt-4 text-xs text-slate-500">
                Documento generado por OmniRead Studio. Este recibo acredita el pago registrado en el portal.
            </footer>
        </article>
    </div>
</body>
</html>
