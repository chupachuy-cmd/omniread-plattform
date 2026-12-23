<x-layouts.app :title="'Proyecto #'.$book->id.' — '.$book->title" max-width="max-w-6xl">
    @php($statusKeys = array_keys($statusLabels))
    @php($currentIndex = array_search($book->status, $statusKeys, true))
    @php($currentStatusMeta = $statusLabels[$book->status] ?? ['label' => $book->status, 'badge' => 'border-slate-300 bg-slate-100 text-slate-800'])

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
            <a
                href="{{ route('books.index') }}"
                class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-700 underline-offset-2 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
            >
                ← Volver a proyectos
            </a>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    #{{ $book->id }} · {{ $book->title }}
                </h1>
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $currentStatusMeta['badge'] }}">
                    {{ $currentStatusMeta['label'] }}
                </span>
            </div>
            <p class="text-sm text-slate-600">
                Autor: <span class="font-medium text-slate-900">{{ $book->author }}</span>
                · Registrado el {{ $book->created_at->format('d/m/Y H:i') }}
            </p>
        </div>
    </div>

    {{-- 6-step accessible production timeline --}}
    <nav aria-label="Progreso de producción" class="mb-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <ol class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($statusLabels as $key => $meta)
                @php($stepIdx = array_search($key, $statusKeys, true))
                @php($isDone = $currentIndex !== false && $stepIdx < $currentIndex)
                @php($isCurrent = $key === $book->status)
                <li
                    @if ($isCurrent) aria-current="step" @endif
                    class="flex flex-col gap-1 rounded-xl border p-3 text-xs {{ $isCurrent ? 'border-indigo-700 bg-indigo-50 font-bold text-indigo-950' : ($isDone ? 'border-emerald-300 bg-emerald-50/70 font-semibold text-emerald-950' : 'border-slate-200 bg-slate-50 text-slate-500') }}"
                >
                    <span class="text-[11px] tracking-wide uppercase">
                        Paso {{ $stepIdx + 1 }} @if ($isDone) · Listo @elseif ($isCurrent) · Actual @endif
                    </span>
                    <span class="text-sm">{{ $meta['label'] }}</span>
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        {{-- Left / Main column --}}
        <div class="flex flex-col gap-8 lg:col-span-2">
            {{-- Deliverables section --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="mb-5 border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Entregables finales protegidos</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Archivos finales EPUB 3, informes de auditoría WCAG 2.1 AA y paquetes ONIX XML resguardados en disco privado.
                    </p>
                </div>

                @if ($book->deliverables->isEmpty())
                    <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                        Todavía no hay entregables disponibles para este proyecto. Aparecerán aquí cuando el equipo editorial los libere.
                    </p>
                @else
                    <ul class="flex flex-col gap-3">
                        @foreach ($book->deliverables as $deliverable)
                            <li class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="flex flex-col gap-1">
                                    <p class="text-sm font-semibold text-slate-900">{{ $deliverable->title }}</p>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                        <span class="rounded-md border border-slate-300 bg-white px-2 py-0.5 font-medium text-slate-700">
                                            {{ $deliverableTypes[$deliverable->type] ?? $deliverable->type }}
                                        </span>
                                        @if ($deliverable->client_downloaded)
                                            <span class="font-semibold text-emerald-800">✓ Descargado por cliente</span>
                                        @else
                                            <span>Pendiente de descarga por cliente</span>
                                        @endif
                                    </div>
                                </div>

                                <a
                                    href="{{ route('deliverables.download', $deliverable) }}"
                                    class="inline-flex min-h-11 items-center rounded-xl bg-indigo-700 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                                >
                                    Descargar archivo
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Source files section --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="mb-5 border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Archivos fuente recibidos</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Manuscritos, recursos gráficos y documentos de referencia cargados en almacenamiento privado.
                    </p>
                </div>

                @if ($book->bookFiles->isEmpty())
                    <p class="text-sm text-slate-600">No hay archivos fuente registrados.</p>
                @else
                    <ul class="flex flex-col gap-3">
                        @foreach ($book->bookFiles as $file)
                            <li class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4">
                                <div class="flex flex-col gap-1">
                                    <p class="text-sm font-semibold text-slate-900">{{ $file->original_filename }}</p>
                                    <p class="text-xs text-slate-600">
                                        {{ $fileTypeLabels[$file->file_type] ?? $file->file_type }}
                                        · {{ number_format($file->file_size_bytes / 1024, 1) }} KB
                                    </p>
                                </div>

                                <a
                                    href="{{ route('books.files.download', [$book, $file]) }}"
                                    class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    Descargar original
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Metadata & Editorial Profile details --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-4 border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900">Ficha técnica editorial</h2>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">Servicio</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $serviceTypes[$book->service_type]['label'] ?? $book->service_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">Idioma (BCP 47)</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $book->language }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">ISBN</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $book->isbn ?: 'No especificado' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">DOI</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $book->doi ?: 'No especificado' }}</dd>
                    </div>
                    @if ($book->client_notes)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-slate-500 uppercase">Notas del cliente</dt>
                            <dd class="mt-1 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-slate-800">{{ $book->client_notes }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($book->editorialProfile)
                    <div class="mt-6 border-t border-slate-200 pt-5">
                        <h3 class="text-base font-semibold text-indigo-950">
                            Perfil editorial vinculado: {{ $book->editorialProfile->publisher_brand }}
                        </h3>
                        <dl class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold text-slate-500 uppercase">Código ONIX</dt>
                                <dd class="mt-0.5 text-slate-900">{{ $book->editorialProfile->onix_publisher_code ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500 uppercase">Idioma predeterminado</dt>
                                <dd class="mt-0.5 text-slate-900">{{ $book->editorialProfile->default_language }}</dd>
                            </div>
                            @if ($book->editorialProfile->alt_text_guidelines)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold text-slate-500 uppercase">Lineamientos alt-text</dt>
                                    <dd class="mt-0.5 text-slate-800">{{ $book->editorialProfile->alt_text_guidelines }}</dd>
                                </div>
                            @endif
                            @if ($book->editorialProfile->footnotes_policy)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold text-slate-500 uppercase">Política de notas al pie</dt>
                                    <dd class="mt-0.5 text-slate-800">{{ $book->editorialProfile->footnotes_policy }}</dd>
                                </div>
                            @endif
                            @if (! empty($book->editorialProfile->typography_settings))
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold text-slate-500 uppercase">Tipografía</dt>
                                    <dd class="mt-1 flex flex-wrap gap-2">
                                        @foreach ($book->editorialProfile->typography_settings as $typoKey => $typoVal)
                                            <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-900">
                                                {{ $typoKey }}: {{ $typoVal }}
                                            </span>
                                        @endforeach
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                @endif
            </section>

            {{-- Commercial / billing summary --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-4 border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900">Facturación del proyecto</h2>

                @if ($book->order)
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-col gap-1 text-sm">
                            <p class="font-semibold text-slate-900">Orden {{ $book->order->number ?? '#'.$book->order->id }}</p>
                            <p class="text-slate-600">
                                Estado:
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $book->order->status->badgeClasses() }}">{{ $book->order->status->label() }}</span>
                            </p>
                            <p class="text-slate-600">Total: {{ \App\Support\Money::format($book->order->total_cents, $book->order->currency) }}</p>
                        </div>
                        <a
                            href="{{ route('orders.show', $book->order) }}"
                            class="inline-flex min-h-10 items-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                        >
                            Ver cotización y pagos
                        </a>
                    </div>
                @else
                    <p class="text-sm text-slate-600">Este proyecto aún no tiene una orden comercial.</p>
                    @if ($isEffectiveAdmin)
                        <a
                            href="{{ route('orders.create', $book) }}"
                            class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                        >
                            Generar cotización
                        </a>
                    @endif
                @endif
            </section>
        </div>

        {{-- Right column: Client card + Admin management controls --}}
        <aside class="flex flex-col gap-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Titular del proyecto</h2>
                <dl class="mt-3 flex flex-col gap-2 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Nombre</dt>
                        <dd class="font-medium text-slate-900">{{ $book->user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Correo</dt>
                        <dd class="text-slate-700">{{ $book->user->email }}</dd>
                    </div>
                    @if ($book->user->organization_name)
                        <div>
                            <dt class="text-xs text-slate-500">Organización</dt>
                            <dd class="font-medium text-slate-900">{{ $book->user->organization_name }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($isEffectiveAdmin)
                {{-- Admin Control 1: Update production status --}}
                <section class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-6 shadow-xs">
                    <h2 class="text-base font-semibold text-indigo-950">Actualizar estado de producción</h2>

                    @if ($availableStatuses === [])
                        <p class="mt-4 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-700">
                            El proyecto está en su estado final ({{ $currentStatus->label() }}). No hay transiciones disponibles.
                        </p>
                    @else
                        <form action="{{ route('books.status.update', $book) }}" method="POST" class="mt-4 flex flex-col gap-4">
                            @csrf
                            @method('PATCH')

                            <div class="flex flex-col gap-1.5">
                                <label for="book-status" class="text-xs font-semibold text-slate-800">Nuevo estado</label>
                                <p class="text-xs text-slate-600">Etapa actual: {{ $currentStatus->label() }}</p>
                                <select
                                    id="book-status"
                                    name="status"
                                    class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    @foreach ($availableStatuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                            >
                                Guardar estado
                            </button>
                        </form>
                    @endif
                </section>

                {{-- Admin Control 2: Upload final protected deliverable --}}
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-6 shadow-xs">
                    <h2 class="text-base font-semibold text-emerald-950">Subir entregable final</h2>
                    <p class="mt-1 text-xs text-slate-600">
                        El archivo se resguarda en disco privado y solo podrá descargarlo el titular o un administrador.
                    </p>

                    <form
                        action="{{ route('books.deliverables.store', $book) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="mt-4 flex flex-col gap-4"
                    >
                        @csrf

                        <div class="flex flex-col gap-1.5">
                            <label for="deliverable-title" class="text-xs font-semibold text-slate-800">
                                Título del entregable <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="deliverable-title"
                                name="title"
                                value="{{ old('title') }}"
                                required
                                placeholder="Ej. EPUB 3 Accesible Certificado v1"
                                class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >
                            @error('title')
                                <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="deliverable-type" class="text-xs font-semibold text-slate-800">
                                Tipo de entregable <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="deliverable-type"
                                name="type"
                                required
                                class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >
                                @foreach ($deliverableTypes as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}" @selected(old('type') === $typeKey)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="deliverable-file" class="text-xs font-semibold text-slate-800">
                                Archivo (.epub, .html, .pdf, .xml) <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="file"
                                id="deliverable-file"
                                name="deliverable_file"
                                required
                                accept=".epub,.html,.htm,.pdf,.xml"
                                class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3 py-2 text-xs text-slate-800 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-100 file:px-2.5 py-1 file:font-semibold file:text-emerald-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >
                            @error('deliverable_file')
                                <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-emerald-950"
                        >
                            Publicar entregable
                        </button>
                    </form>
                </section>

                {{-- Admin Control 3: Activity history --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-semibold text-slate-900">Historial de actividad</h2>
                    <p class="mt-1 text-xs text-slate-600">Últimos 20 eventos registrados para este proyecto.</p>

                    @if ($activities->isEmpty())
                        <p class="mt-4 text-sm text-slate-600">Sin actividad registrada.</p>
                    @else
                        <ol class="mt-4 flex flex-col gap-3">
                            @foreach ($activities as $activity)
                                <li class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                                    <p class="text-sm font-semibold text-slate-900">{{ $activity->description() }}</p>
                                    @if ($activity->detail())
                                        <p class="mt-0.5 text-xs text-slate-700">{{ $activity->detail() }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $activity->user?->name ?? 'Sistema' }} · {{ $activity->created_at->format('d/m/Y H:i') }}
                                    </p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endif
        </aside>
    </div>
</x-layouts.app>
