<x-layouts.app :title="$isEffectiveAdmin ? 'Panel editorial' : 'Mis proyectos'" max-width="max-w-6xl">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                {{ $isEffectiveAdmin ? 'Gestión editorial de proyectos' : 'Mis proyectos EPUB 3' }}
            </h1>
            <p class="text-sm text-slate-600">
                @if ($isEffectiveAdmin)
                    Supervisa manuscritos recibidos, actualiza estados de producción y carga entregables protegidos.
                @else
                    Consulta el avance de tus manuscritos y descarga tus entregables accesibles cuando estén listos.
                @endif
            </p>
        </div>

        <a
            href="{{ route('books.create') }}"
            class="inline-flex min-h-12 items-center justify-center rounded-xl bg-indigo-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
        >
            + Enviar nuevo manuscrito
        </a>
    </div>

    {{-- Workflow summary counters --}}
    <section aria-label="Resumen por estado" class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($statusLabels as $statusKey => $meta)
            <a
                href="{{ route('books.index', array_filter(['status' => $statusFilter === $statusKey ? null : $statusKey, 'q' => $search ?: null])) }}"
                class="flex flex-col gap-1 rounded-xl border p-4 transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 {{ $statusFilter === $statusKey ? 'border-indigo-700 bg-indigo-50 shadow-xs' : 'border-slate-200 bg-white hover:border-indigo-300' }}"
            >
                <span class="text-xs font-semibold text-slate-600">{{ $meta['label'] }}</span>
                <span class="text-2xl font-bold text-slate-900">{{ $statusCounts[$statusKey] ?? 0 }}</span>
            </a>
        @endforeach
    </section>

    {{-- Search and status filter --}}
    <search class="mb-6 block rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <form action="{{ route('books.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex grow flex-col gap-1">
                <label for="q" class="text-xs font-semibold text-slate-700">
                    Buscar por título, autor, ISBN{{ $isEffectiveAdmin ? ' o cliente' : '' }}
                </label>
                <input
                    type="search"
                    id="q"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Ej. Tratado de Accesibilidad o 978..."
                    class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div class="flex flex-col gap-1 sm:w-56">
                <label for="status" class="text-xs font-semibold text-slate-700">Filtrar por estado</label>
                <select
                    id="status"
                    name="status"
                    class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                    <option value="">Todos los estados</option>
                    @foreach ($statusLabels as $statusKey => $meta)
                        <option value="{{ $statusKey }}" @selected($statusFilter === $statusKey)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                    Filtrar
                </button>
                @if ($search !== '' || $statusFilter !== '')
                    <a
                        href="{{ route('books.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                        Limpiar
                    </a>
                @endif
            </div>
        </form>
    </search>

    @if ($books->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <h2 class="text-lg font-semibold text-slate-900">Aún no hay proyectos en esta vista</h2>
            <p class="mt-2 text-sm text-slate-600">
                Envía tu primer manuscrito para iniciar la producción de un EPUB 3 conforme a WCAG 2.1 AA.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('books.create') }}"
                    class="inline-flex min-h-12 items-center justify-center rounded-xl bg-indigo-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                >
                    Enviar manuscrito ahora
                </a>
            </div>
        </section>
    @else
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-700 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Obra</th>
                        @if ($isEffectiveAdmin)
                            <th scope="col" class="px-5 py-3.5">Cliente</th>
                        @endif
                        <th scope="col" class="px-5 py-3.5">Servicio</th>
                        <th scope="col" class="px-5 py-3.5">Estado</th>
                        <th scope="col" class="px-5 py-3.5">Archivos / Entregables</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($books as $book)
                        @php($statusMeta = $statusLabels[$book->status] ?? ['label' => $book->status, 'badge' => 'border-slate-300 bg-slate-100 text-slate-800'])
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="flex flex-col gap-0.5">
                                    <a
                                        href="{{ route('books.show', $book) }}"
                                        class="font-semibold text-slate-900 underline-offset-2 hover:text-indigo-700 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                    >
                                        #{{ $book->id }} · {{ $book->title }}
                                    </a>
                                    <span class="text-xs text-slate-600">{{ $book->author }}</span>
                                    @if ($book->editorialProfile)
                                        <span class="text-xs font-medium text-indigo-700">
                                            Sello: {{ $book->editorialProfile->publisher_brand }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            @if ($isEffectiveAdmin)
                                <td class="px-5 py-4">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-slate-900">{{ $book->user->name }}</span>
                                        <span class="text-xs text-slate-600">{{ $book->user->organization_name ?: $book->user->email }}</span>
                                    </div>
                                </td>
                            @endif

                            <td class="px-5 py-4 text-slate-700">
                                {{ $serviceTypes[$book->service_type]['label'] ?? $book->service_type }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusMeta['badge'] }}">
                                    {{ $statusMeta['label'] }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-xs text-slate-700">
                                @php($visibleDeliverables = $isEffectiveAdmin || $book->areDeliverablesReleased() ? $book->deliverables_count : 0)
                                <div>{{ $book->book_files_count }} {{ $book->book_files_count === 1 ? 'archivo fuente' : 'archivos fuente' }}</div>
                                <div class="font-semibold {{ $visibleDeliverables > 0 ? 'text-emerald-800' : 'text-slate-500' }}">
                                    {{ $visibleDeliverables }} {{ $visibleDeliverables === 1 ? 'entregable' : 'entregables' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a
                                    href="{{ route('books.show', $book) }}"
                                    class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-800 transition hover:border-indigo-400 hover:bg-indigo-50 hover:text-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    Ver detalle
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($books->hasPages())
            <div class="mt-6">
                {{ $books->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>
