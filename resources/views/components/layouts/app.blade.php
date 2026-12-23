@props([
    'title' => 'OmniRead Studio',
    'maxWidth' => 'max-w-5xl',
])
@php
    $authUser = auth()->user();
    $activeMode = \App\Support\AdminViewMode::current($authUser);
    $isEffectiveAdmin = \App\Support\AdminViewMode::isEffectiveAdmin($authUser);
    $isPreviewing = \App\Support\AdminViewMode::isPreviewing($authUser);
    $modeLabels = \App\Support\AdminViewMode::labels();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — OmniRead Studio</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-indigo-700 focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white focus:outline-3 focus:outline-offset-2 focus:outline-indigo-950"
    >
        Saltar al contenido principal
    </a>

    <div id="form-live-announcer" aria-live="polite" aria-atomic="true" class="sr-only"></div>

    {{-- Persistent high-contrast banner when an admin previews a client perspective --}}
    @if ($isPreviewing)
        <div role="region" aria-label="Modo de previsualización activo" class="border-b border-amber-400 bg-amber-100 text-amber-950">
            <div class="mx-auto flex {{ $maxWidth }} flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold sm:text-sm">
                    Modo previsualización activo: estás viendo OmniRead Studio como
                    <span class="underline decoration-amber-700 decoration-2 underline-offset-2">{{ $modeLabels[$activeMode] ?? $activeMode }}</span>.
                </p>
                <form action="{{ route('admin.view-mode.update') }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        name="mode"
                        value="{{ \App\Support\AdminViewMode::MODE_ADMIN }}"
                        class="inline-flex min-h-9 cursor-pointer items-center rounded-lg bg-amber-950 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-amber-950"
                    >
                        Volver a vista Admin
                    </button>
                </form>
            </div>
        </div>
    @endif

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex {{ $maxWidth }} flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center gap-6">
                <a
                    href="{{ auth()->check() ? route('books.index') : route('login') }}"
                    class="flex items-center gap-3 rounded-lg focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                    <x-brand-logo class="h-12 w-auto sm:h-14" />
                    <span class="hidden text-xs font-medium leading-tight text-slate-600 lg:block">
                        EPUB 3 Accesible<br>WCAG 2.1 AA / EAA
                    </span>
                </a>

                @auth
                    <nav aria-label="Navegación principal" class="flex items-center gap-1">
                        <a
                            href="{{ route('books.index') }}"
                            @if (request()->routeIs('books.index', 'books.show')) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-semibold transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 {{ request()->routeIs('books.index', 'books.show') ? 'bg-indigo-50 text-indigo-800' : 'text-slate-700 hover:bg-slate-100' }}"
                        >
                            {{ $isEffectiveAdmin ? 'Panel editorial' : 'Mis proyectos' }}
                        </a>
                        <a
                            href="{{ route('books.create') }}"
                            @if (request()->routeIs('books.create')) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-semibold transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 {{ request()->routeIs('books.create') ? 'bg-indigo-50 text-indigo-800' : 'text-slate-700 hover:bg-slate-100' }}"
                        >
                            Enviar manuscrito
                        </a>
                        <a
                            href="{{ route('orders.index') }}"
                            @if (request()->routeIs('orders.*', 'invoices.*', 'receipts.*')) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-semibold transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 {{ request()->routeIs('orders.*', 'invoices.*', 'receipts.*') ? 'bg-indigo-50 text-indigo-800' : 'text-slate-700 hover:bg-slate-100' }}"
                        >
                            Facturación
                        </a>
                    </nav>
                @endauth
            </div>

            @auth
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800">
                        @if ($isEffectiveAdmin)
                            Equipo interno · Admin
                        @elseif ($activeMode === \App\Support\AdminViewMode::MODE_PUBLISHER)
                            Cuenta Editorial
                        @else
                            Autor Exprés
                        @endif
                    </span>
                    <span class="text-sm font-medium text-slate-700">{{ $authUser->name }}</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                        >
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            @else
                <nav aria-label="Acceso" class="flex items-center gap-2">
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex min-h-11 items-center rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                        Iniciar sesión
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="inline-flex min-h-11 items-center rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                    >
                        Crear cuenta
                    </a>
                </nav>
            @endauth
        </div>

        {{-- Admin-only perspective switcher --}}
        @if ($authUser?->isAdmin())
            <div class="border-t border-slate-100 bg-slate-50/80">
                <div class="mx-auto flex {{ $maxWidth }} flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
                    <span class="text-xs font-semibold text-slate-700">
                        Cambiar perspectiva de superadmin:
                    </span>
                    <form
                        action="{{ route('admin.view-mode.update') }}"
                        method="POST"
                        aria-label="Cambiar perspectiva de superadmin"
                        class="flex flex-wrap items-center gap-1.5"
                    >
                        @csrf
                        @foreach ($modeLabels as $modeKey => $modeLabel)
                            @php($selected = $activeMode === $modeKey)
                            <button
                                type="submit"
                                name="mode"
                                value="{{ $modeKey }}"
                                aria-pressed="{{ $selected ? 'true' : 'false' }}"
                                class="inline-flex min-h-9 cursor-pointer items-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 {{ $selected ? 'border-indigo-700 bg-indigo-700 text-white shadow-2xs' : 'border-slate-300 bg-white text-slate-800 hover:border-indigo-400 hover:bg-indigo-50' }}"
                            >
                                {{ $modeLabel }}
                            </button>
                        @endforeach
                    </form>
                </div>
            </div>
        @endif
    </header>

    <main id="main-content" class="mx-auto {{ $maxWidth }} px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        @if (session('status'))
            <div
                role="status"
                aria-live="polite"
                class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-950 shadow-xs"
            >
                <svg class="mt-0.5 size-5 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                </svg>
                <p class="text-sm font-medium leading-relaxed">{{ session('status') }}</p>
            </div>
        @endif

        {{ $slot }}
    </main>

    @stack('scripts')
</body>
</html>
