<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura {{ $invoice->number }} — OmniRead Studio</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 p-6 text-slate-900">
    <div class="mx-auto max-w-3xl">
        <div class="mb-4 flex justify-end">
            <button onclick="window.print()" class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white print:hidden">Imprimir / Guardar PDF</button>
        </div>

        <article class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <x-brand-logo class="h-14 w-auto" />
                    <p class="mt-2 text-sm text-slate-600">EPUB 3 Accesible · WCAG 2.1 AA / EAA</p>
                </div>
                <div class="text-right text-sm">
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Factura</p>
                    <p class="text-lg font-bold">{{ $invoice->number }}</p>
                    <p class="text-slate-600">{{ $invoice->issued_at?->format('d/m/Y') }}</p>
                    @if ($invoice->due_at)
                        <p class="text-slate-600">Vence {{ $invoice->due_at->format('d/m/Y') }}</p>
                    @endif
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
                    <p class="text-sm text-slate-600">{{ $order->book?->author }}</p>
                </div>
            </section>

            <table class="my-6 w-full text-sm">
                <thead class="border-b border-slate-300 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="py-2">Descripción</th>
                        <th class="py-2 text-right">Cant.</th>
                        <th class="py-2 text-right">Precio</th>
                        <th class="py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="py-2">{{ $item->description }}</td>
                            <td class="py-2 text-right">{{ $item->quantity }}</td>
                            <td class="py-2 text-right">{{ \App\Support\Money::format($item->unit_price_cents, $invoice->currency) }}</td>
                            <td class="py-2 text-right">{{ \App\Support\Money::format($item->total_cents, $invoice->currency) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="pt-3 text-right text-slate-600">Subtotal</td>
                        <td class="pt-3 text-right">{{ \App\Support\Money::format($invoice->subtotal_cents, $invoice->currency) }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-right text-slate-600">Impuestos</td>
                        <td class="text-right">{{ \App\Support\Money::format($invoice->tax_total_cents, $invoice->currency) }}</td>
                    </tr>
                    <tr class="border-t border-slate-300">
                        <td colspan="3" class="pt-2 text-right font-semibold">Total</td>
                        <td class="pt-2 text-right text-lg font-bold">{{ \App\Support\Money::format($invoice->total_cents, $invoice->currency) }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="pt-1 text-right text-slate-600">Pagado</td>
                        <td class="pt-1 text-right">{{ \App\Support\Money::format($invoice->amount_paid_cents, $invoice->currency) }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-right font-semibold text-slate-800">Saldo</td>
                        <td class="text-right font-semibold text-slate-900">{{ \App\Support\Money::format($invoice->remainingCents(), $invoice->currency) }}</td>
                    </tr>
                </tfoot>
            </table>

            <p class="text-sm text-slate-600">
                Estado: <span class="font-semibold text-slate-900">{{ $invoice->status->label() }}</span>
            </p>

            <footer class="mt-8 border-t border-slate-200 pt-4 text-xs text-slate-500">
                Documento generado por OmniRead Studio.
            </footer>
        </article>
    </div>
</body>
</html>
