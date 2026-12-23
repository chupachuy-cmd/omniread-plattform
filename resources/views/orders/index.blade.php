<x-layouts.app :title="'Facturación'" max-width="max-w-6xl">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Facturación</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $isAdmin ? 'Órdenes Comerciales de Todos Los Clientes' : 'Tus Cotizaciones, Facturas y Pagos' }}
            </p>
        </div>
        <a
            href="{{ route('books.index') }}"
            class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
        >
            Volver a proyectos
        </a>
    </div>

    @if ($orders->isEmpty())
        <p class="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-600">
            Todavía no hay órdenes comerciales registradas.
        </p>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Orden</th>
                        <th scope="col" class="px-4 py-3">Proyecto</th>
                        @if ($isAdmin)
                            <th scope="col" class="px-4 py-3">Cliente</th>
                        @endif
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3 text-right">Total</th>
                        <th scope="col" class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($orders as $order)
                        <tr class="align-top">
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $order->number ?? '#'.$order->id }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ $order->book?->title ?? '—' }}</p>
                                <p class="text-xs text-slate-600">{{ $order->book?->author }}</p>
                            </td>
                            @if ($isAdmin)
                                <td class="px-4 py-3">
                                    <p class="text-slate-900">{{ $order->user?->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $order->user?->organization_name ?? $order->user?->email }}</p>
                                </td>
                            @endif
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $order->status->badgeClasses() }}">
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-slate-900">
                                {{ \App\Support\Money::format($order->total_cents, $order->currency) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    href="{{ route('orders.show', $order) }}"
                                    class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    Ver
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    @endif
</x-layouts.app>
