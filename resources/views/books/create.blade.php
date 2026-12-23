<x-layouts.app title="Enviar manuscrito" max-width="max-w-4xl">
    <div class="mb-8 flex flex-col gap-2">
        <h1 id="form-heading" class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
            @if ($isPublisher)
                Nuevo proyecto editorial accesible
            @else
                Enviar tu manuscrito
            @endif
        </h1>
        <p class="text-base leading-relaxed text-slate-700">
            @if ($isPublisher)
                Carga el manuscrito, vincula o registra los lineamientos de tu sello editorial y adjunta recursos de apoyo. Todos los archivos se almacenan en un disco privado con acceso restringido a tu cuenta y al equipo editorial.
            @else
                Sube tu manuscrito en menos de un minuto. Nuestro equipo revisará tu obra y preparará tu EPUB 3 accesible conforme a WCAG 2.1 AA y la European Accessibility Act.
            @endif
        </p>
        <p class="text-sm text-slate-600">
            Los campos marcados con <span class="font-semibold text-red-700" aria-hidden="true">*</span><span class="sr-only">asterisco</span> son obligatorios.
        </p>
    </div>

        {{-- Server-side validation error summary (WCAG 2.1 AA 3.3.1 / 3.3.3) --}}
        @if ($errors->any())
            <div
                id="error-summary"
                role="alert"
                tabindex="-1"
                class="mb-8 rounded-xl border-2 border-red-700 bg-red-50 p-5 text-red-950 shadow-xs"
            >
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 size-5 shrink-0 text-red-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                    <div class="flex flex-col gap-2">
                        <h2 class="text-base font-bold text-red-900">
                            Hay {{ $errors->count() }} {{ $errors->count() === 1 ? 'error que corregir' : 'errores que corregir' }} antes de enviar el proyecto
                        </h2>
                        <ul class="list-disc space-y-1 pl-5 text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form
            id="manuscript-upload-form"
            action="{{ route('books.store') }}"
            method="POST"
            enctype="multipart/form-data"
            aria-labelledby="form-heading"
            class="flex flex-col gap-8"
        >
            @csrf

            {{-- SECTION 1: Core book metadata (both author_simple and publisher) --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                <div class="mb-6 border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Datos de la obra</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Información esencial para registrar tu proyecto en el flujo editorial.
                    </p>
                </div>

                <div class="flex flex-col gap-6">
                    {{-- Title --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="title" class="text-sm font-semibold text-slate-900">
                            Título del libro <span class="text-red-700" aria-hidden="true">*</span>
                        </label>
                        <span id="title-hint" class="text-xs text-slate-600">
                            Incluye el subtítulo si deseas que aparezca en los metadatos EPUB.
                        </span>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="{{ old('title') }}"
                            required
                            maxlength="255"
                            enterkeyhint="next"
                            aria-describedby="title-hint{{ $errors->has('title') ? ' title-server-error' : '' }}"
                            aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}"
                            data-error="title-client-error"
                            class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                        >
                        <p id="title-client-error" class="client-error-msg items-center gap-1.5 text-sm font-medium text-red-700">
                            <span role="img" aria-label="Error">⚠</span>
                            <span>Ingresa el título del libro antes de continuar.</span>
                        </p>
                        @error('title')
                            <p id="title-server-error" class="flex items-center gap-1.5 text-sm font-medium text-red-700">
                                <span role="img" aria-label="Error">⚠</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Author --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="author" class="text-sm font-semibold text-slate-900">
                            Autor o autores <span class="text-red-700" aria-hidden="true">*</span>
                        </label>
                        <span id="author-hint" class="text-xs text-slate-600">
                            Separa múltiples autores con coma (ej. Elena Ramírez, Carlos Soto).
                        </span>
                        <input
                            type="text"
                            id="author"
                            name="author"
                            value="{{ old('author') }}"
                            required
                            maxlength="255"
                            autocomplete="name"
                            enterkeyhint="next"
                            aria-describedby="author-hint{{ $errors->has('author') ? ' author-server-error' : '' }}"
                            aria-invalid="{{ $errors->has('author') ? 'true' : 'false' }}"
                            data-error="author-client-error"
                            class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                        >
                        <p id="author-client-error" class="client-error-msg items-center gap-1.5 text-sm font-medium text-red-700">
                            <span role="img" aria-label="Error">⚠</span>
                            <span>Ingresa el nombre del autor o autores.</span>
                        </p>
                        @error('author')
                            <p id="author-server-error" class="flex items-center gap-1.5 text-sm font-medium text-red-700">
                                <span role="img" aria-label="Error">⚠</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    @if ($isPublisher)
                        {{-- Publisher-only metadata --}}
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                            <div class="flex flex-col gap-1.5">
                                <label for="isbn" class="text-sm font-semibold text-slate-900">
                                    ISBN (EPUB)
                                </label>
                                <span id="isbn-hint" class="text-xs text-slate-600">
                                    Opcional · Formato ISBN-13.
                                </span>
                                <input
                                    type="text"
                                    id="isbn"
                                    name="isbn"
                                    value="{{ old('isbn') }}"
                                    maxlength="32"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    inputmode="numeric"
                                    aria-describedby="isbn-hint{{ $errors->has('isbn') ? ' isbn-server-error' : '' }}"
                                    aria-invalid="{{ $errors->has('isbn') ? 'true' : 'false' }}"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                @error('isbn')
                                    <p id="isbn-server-error" class="text-sm font-medium text-red-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="doi" class="text-sm font-semibold text-slate-900">
                                    DOI
                                </label>
                                <span id="doi-hint" class="text-xs text-slate-600">
                                    Opcional · Ej. 10.1000/xyz123.
                                </span>
                                <input
                                    type="text"
                                    id="doi"
                                    name="doi"
                                    value="{{ old('doi') }}"
                                    maxlength="128"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    aria-describedby="doi-hint{{ $errors->has('doi') ? ' doi-server-error' : '' }}"
                                    aria-invalid="{{ $errors->has('doi') ? 'true' : 'false' }}"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                @error('doi')
                                    <p id="doi-server-error" class="text-sm font-medium text-red-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="language" class="text-sm font-semibold text-slate-900">
                                    Idioma principal
                                </label>
                                <span id="language-hint" class="text-xs text-slate-600">
                                    Etiqueta BCP 47 para síntesis de voz.
                                </span>
                                <select
                                    id="language"
                                    name="language"
                                    aria-describedby="language-hint"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    @php($selectedLanguage = old('language', 'es'))
                                    <option value="es" @selected($selectedLanguage === 'es')>Español (es)</option>
                                    <option value="es-MX" @selected($selectedLanguage === 'es-MX')>Español — México (es-MX)</option>
                                    <option value="es-ES" @selected($selectedLanguage === 'es-ES')>Español — España (es-ES)</option>
                                    <option value="en" @selected($selectedLanguage === 'en')>Inglés (en)</option>
                                    <option value="fr" @selected($selectedLanguage === 'fr')>Francés (fr)</option>
                                    <option value="pt" @selected($selectedLanguage === 'pt')>Portugués (pt)</option>
                                    <option value="de" @selected($selectedLanguage === 'de')>Alemán (de)</option>
                                    <option value="it" @selected($selectedLanguage === 'it')>Italiano (it)</option>
                                </select>
                            </div>
                        </div>

                        {{-- Service Type (4 options -> visible radio buttons per UX best practices) --}}
                        <fieldset class="flex flex-col gap-3">
                            <legend class="text-sm font-semibold text-slate-900">
                                Tipo de servicio solicitado
                            </legend>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @php($selectedService = old('service_type', \App\Models\Book::SERVICE_EPUB_SIMPLE))
                                @foreach ($serviceTypes as $value => $meta)
                                    <label
                                        for="service_{{ $value }}"
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 bg-slate-50/70 p-4 transition hover:border-indigo-400 hover:bg-indigo-50/40 has-checked:border-indigo-700 has-checked:bg-indigo-50 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-indigo-700"
                                    >
                                        <input
                                            type="radio"
                                            id="service_{{ $value }}"
                                            name="service_type"
                                            value="{{ $value }}"
                                            @checked($selectedService === $value)
                                            class="mt-1 size-4 shrink-0 accent-indigo-700"
                                        >
                                        <span class="flex flex-col gap-0.5">
                                            <span class="text-sm font-semibold text-slate-900">{{ $meta['label'] }}</span>
                                            <span class="text-xs leading-relaxed text-slate-600">{{ $meta['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('service_type')
                                <p class="text-sm font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </fieldset>
                    @endif
                </div>
            </section>

            {{-- SECTION 2: Editorial Profile (ONLY for publishers / admins) --}}
            @if ($isPublisher)
                @php($profileMode = old('editorial_profile_mode', $editorialProfiles->isNotEmpty() ? 'existing' : 'none'))
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                    <div class="mb-6 border-b border-slate-100 pb-4">
                        <h2 class="text-lg font-semibold text-slate-900">Perfil editorial y lineamientos</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Aplica reglas consistentes de texto alternativo, notas al pie, tipografía y metadatos ONIX para tu catálogo.
                        </p>
                    </div>

                    <fieldset class="flex flex-col gap-4">
                        <legend class="text-sm font-semibold text-slate-900">
                            ¿Cómo deseas gestionar el perfil editorial de este libro?
                        </legend>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <label
                                for="profile_mode_none"
                                class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 bg-slate-50/70 px-4 py-3.5 transition hover:border-indigo-400 has-checked:border-indigo-700 has-checked:bg-indigo-50 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-indigo-700"
                            >
                                <input
                                    type="radio"
                                    id="profile_mode_none"
                                    name="editorial_profile_mode"
                                    value="none"
                                    @checked($profileMode === 'none')
                                    class="size-4 shrink-0 accent-indigo-700"
                                >
                                <span class="text-sm font-medium text-slate-900">Sin perfil específico</span>
                            </label>

                            <label
                                for="profile_mode_existing"
                                class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 bg-slate-50/70 px-4 py-3.5 transition hover:border-indigo-400 has-checked:border-indigo-700 has-checked:bg-indigo-50 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-indigo-700 {{ $editorialProfiles->isEmpty() ? 'opacity-60' : '' }}"
                            >
                                <input
                                    type="radio"
                                    id="profile_mode_existing"
                                    name="editorial_profile_mode"
                                    value="existing"
                                    aria-controls="existing-profile-panel"
                                    aria-expanded="{{ $profileMode === 'existing' ? 'true' : 'false' }}"
                                    @checked($profileMode === 'existing')
                                    @disabled($editorialProfiles->isEmpty())
                                    class="size-4 shrink-0 accent-indigo-700"
                                >
                                <span class="text-sm font-medium text-slate-900">
                                    Vincular perfil existente ({{ $editorialProfiles->count() }})
                                </span>
                            </label>

                            <label
                                for="profile_mode_new"
                                class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 bg-slate-50/70 px-4 py-3.5 transition hover:border-indigo-400 has-checked:border-indigo-700 has-checked:bg-indigo-50 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-indigo-700"
                            >
                                <input
                                    type="radio"
                                    id="profile_mode_new"
                                    name="editorial_profile_mode"
                                    value="new"
                                    aria-controls="new-profile-panel"
                                    aria-expanded="{{ $profileMode === 'new' ? 'true' : 'false' }}"
                                    @checked($profileMode === 'new')
                                    class="size-4 shrink-0 accent-indigo-700"
                                >
                                <span class="text-sm font-medium text-slate-900">Crear nuevo perfil editorial</span>
                            </label>
                        </div>
                    </fieldset>

                    {{-- Panel A: Existing EditorialProfile selector --}}
                    <div
                        id="existing-profile-panel"
                        class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-5"
                        @if ($profileMode !== 'existing') hidden @endif
                    >
                        <div class="flex flex-col gap-1.5">
                            <label for="editorial_profile_id" class="text-sm font-semibold text-slate-900">
                                Selecciona un perfil editorial <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <span id="editorial-profile-hint" class="text-xs text-slate-600">
                                Se aplicarán las directrices de accesibilidad y tipografía guardadas para ese sello.
                            </span>
                            <select
                                id="editorial_profile_id"
                                name="editorial_profile_id"
                                aria-describedby="editorial-profile-hint{{ $errors->has('editorial_profile_id') ? ' editorial-profile-server-error' : '' }}"
                                aria-invalid="{{ $errors->has('editorial_profile_id') ? 'true' : 'false' }}"
                                @if ($profileMode === 'existing') required @endif
                                class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >
                                <option value="">— Seleccionar sello editorial —</option>
                                @foreach ($editorialProfiles as $profile)
                                    <option
                                        value="{{ $profile->id }}"
                                        @selected((string) old('editorial_profile_id') === (string) $profile->id)
                                    >
                                        {{ $profile->publisher_brand }} ({{ strtoupper($profile->default_language) }}@if ($profile->onix_publisher_code) · ONIX: {{ $profile->onix_publisher_code }}@endif)
                                    </option>
                                @endforeach
                            </select>
                            @error('editorial_profile_id')
                                <p id="editorial-profile-server-error" class="text-sm font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Panel B: Inline creation of a new EditorialProfile --}}
                    <div
                        id="new-profile-panel"
                        class="mt-6 flex flex-col gap-5 rounded-xl border border-indigo-200 bg-indigo-50/40 p-5"
                        @if ($profileMode !== 'new') hidden @endif
                    >
                        <p class="text-sm font-semibold text-indigo-950">
                            Configuración del nuevo perfil editorial
                        </p>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="flex flex-col gap-1.5">
                                <label for="new_profile_brand" class="text-sm font-semibold text-slate-900">
                                    Sello o marca editorial <span class="text-red-700" aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="new_profile_brand"
                                    name="new_profile[publisher_brand]"
                                    value="{{ old('new_profile.publisher_brand') }}"
                                    maxlength="255"
                                    @if ($profileMode === 'new') required @endif
                                    aria-invalid="{{ $errors->has('new_profile.publisher_brand') ? 'true' : 'false' }}"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                @error('new_profile.publisher_brand')
                                    <p class="text-sm font-medium text-red-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="new_profile_onix" class="text-sm font-semibold text-slate-900">
                                    Código ONIX de editorial
                                </label>
                                <input
                                    type="text"
                                    id="new_profile_onix"
                                    name="new_profile[onix_publisher_code]"
                                    value="{{ old('new_profile.onix_publisher_code') }}"
                                    maxlength="64"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="flex flex-col gap-1.5">
                                <label for="new_profile_language" class="text-sm font-semibold text-slate-900">
                                    Idioma predeterminado del sello
                                </label>
                                <select
                                    id="new_profile_language"
                                    name="new_profile[default_language]"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    @php($newProfileLang = old('new_profile.default_language', 'es'))
                                    <option value="es" @selected($newProfileLang === 'es')>Español (es)</option>
                                    <option value="es-MX" @selected($newProfileLang === 'es-MX')>Español — México (es-MX)</option>
                                    <option value="es-ES" @selected($newProfileLang === 'es-ES')>Español — España (es-ES)</option>
                                    <option value="en" @selected($newProfileLang === 'en')>Inglés (en)</option>
                                    <option value="fr" @selected($newProfileLang === 'fr')>Francés (fr)</option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="new_profile_css" class="text-sm font-semibold text-slate-900">
                                    Hoja de estilos CSS personalizada (.css)
                                </label>
                                <input
                                    type="file"
                                    id="new_profile_css"
                                    name="new_profile[custom_css]"
                                    accept=".css,text/css"
                                    class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-3 py-2.5 text-sm text-slate-800 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-800 hover:file:bg-indigo-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                @error('new_profile.custom_css')
                                    <p class="text-sm font-medium text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="new_profile_alt_text" class="text-sm font-semibold text-slate-900">
                                Lineamientos de texto alternativo (alt-text)
                            </label>
                            <textarea
                                id="new_profile_alt_text"
                                name="new_profile[alt_text_guidelines]"
                                rows="2"
                                class="omniread-input w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >{{ old('new_profile.alt_text_guidelines') }}</textarea>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="new_profile_footnotes" class="text-sm font-semibold text-slate-900">
                                Política de notas al pie y referencias
                            </label>
                            <textarea
                                id="new_profile_footnotes"
                                name="new_profile[footnotes_policy]"
                                rows="2"
                                class="omniread-input w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >{{ old('new_profile.footnotes_policy') }}</textarea>
                        </div>

                        <fieldset class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
                            <legend class="px-1 text-xs font-semibold tracking-wide text-slate-700 uppercase">
                                Preferencias tipográficas (JSON)
                            </legend>

                            <div class="flex flex-col gap-1">
                                <label for="typo_font" class="text-xs font-semibold text-slate-800">Familia tipográfica</label>
                                <input
                                    type="text"
                                    id="typo_font"
                                    name="new_profile[typography_settings][font_family]"
                                    value="{{ old('new_profile.typography_settings.font_family') }}"
                                    placeholder="Ej. Georgia, serif"
                                    class="min-h-12 w-full rounded-lg border border-slate-400 px-3 py-2 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                            </div>

                            <div class="flex flex-col gap-1">
                                <label for="typo_size" class="text-xs font-semibold text-slate-800">Tamaño base</label>
                                <input
                                    type="text"
                                    id="typo_size"
                                    name="new_profile[typography_settings][base_font_size]"
                                    value="{{ old('new_profile.typography_settings.base_font_size') }}"
                                    placeholder="Ej. 1rem"
                                    class="min-h-12 w-full rounded-lg border border-slate-400 px-3 py-2 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                            </div>

                            <div class="flex flex-col gap-1">
                                <label for="typo_lh" class="text-xs font-semibold text-slate-800">Interlineado</label>
                                <input
                                    type="text"
                                    id="typo_lh"
                                    name="new_profile[typography_settings][line_height]"
                                    value="{{ old('new_profile.typography_settings.line_height') }}"
                                    placeholder="Ej. 1.6"
                                    class="min-h-12 w-full rounded-lg border border-slate-400 px-3 py-2 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                            </div>
                        </fieldset>
                    </div>
                </section>
            @endif

            {{-- SECTION 3: Accessible Drag & Drop File Upload --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                <div class="mb-6 border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">
                        Archivo del manuscrito <span class="text-red-700" aria-hidden="true">*</span>
                    </h2>
                    <p id="manuscript-hint" class="mt-1 text-sm text-slate-600">
                        Formatos permitidos:
                        <span class="font-semibold text-slate-800">.docx, .doc, .idml, .epub, .pdf, .zip</span>.
                        Tamaño máximo: <span class="font-semibold text-slate-800">250 MB</span>.
                        Resguardado en disco privado fuera del acceso público.
                    </p>
                </div>

                {{-- Drag & Drop Zone with native accessible file input --}}
                <div class="flex flex-col gap-3">
                    <div
                        id="manuscript-dropzone"
                        class="group relative flex flex-col items-center justify-center gap-4 rounded-2xl border-2 border-dashed border-slate-400 bg-slate-50/80 px-6 py-10 text-center transition hover:border-indigo-600 hover:bg-indigo-50/40 has-focus-visible:border-indigo-700 has-focus-visible:ring-4 has-focus-visible:ring-indigo-200"
                    >
                        <input
                            type="file"
                            id="manuscript"
                            name="manuscript"
                            required
                            accept=".docx,.doc,.idml,.epub,.pdf,.zip"
                            aria-describedby="manuscript-hint{{ $errors->has('manuscript') ? ' manuscript-server-error' : '' }}"
                            aria-invalid="{{ $errors->has('manuscript') ? 'true' : 'false' }}"
                            data-error="manuscript-client-error"
                            class="sr-only"
                        >

                        <div
                            class="flex size-14 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-700 transition group-hover:scale-105"
                            aria-hidden="true"
                        >
                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                        </div>

                        <div class="flex flex-col items-center gap-2">
                            <label
                                for="manuscript"
                                class="inline-flex min-h-12 cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-800"
                            >
                                Seleccionar manuscrito
                            </label>
                            <p class="text-sm text-slate-700">
                                o arrastra y suelta tu archivo aquí
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-1.5" aria-hidden="true">
                            @foreach ($allowedExtensions as $ext)
                                <span class="rounded-md border border-slate-300 bg-white px-2 py-0.5 text-xs font-semibold text-slate-700">
                                    .{{ $ext }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    {{-- Selected file preview card --}}
                    <div
                        id="manuscript-preview"
                        hidden
                        class="flex items-center justify-between gap-4 rounded-xl border border-emerald-300 bg-emerald-50/70 px-4 py-3.5"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800" aria-hidden="true">
                                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p id="manuscript-filename" class="truncate text-sm font-semibold text-slate-900"></p>
                                <p id="manuscript-filesize" class="text-xs text-slate-600"></p>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="manuscript-clear-btn"
                            class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                        >
                            Quitar archivo
                        </button>
                    </div>

                    {{-- Client-side file error message --}}
                    <p
                        id="manuscript-client-error"
                        hidden
                        class="flex items-center gap-1.5 text-sm font-medium text-red-700"
                    >
                        <span role="img" aria-label="Error">⚠</span>
                        <span id="manuscript-client-error-text"></span>
                    </p>

                    @error('manuscript')
                        <p id="manuscript-server-error" class="flex items-center gap-1.5 text-sm font-medium text-red-700">
                            <span role="img" aria-label="Error">⚠</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                @if ($isPublisher)
                    {{-- Optional supplementary files & notes for publishers --}}
                    <div class="mt-8 flex flex-col gap-6 border-t border-slate-200 pt-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="flex flex-col gap-1.5">
                                <label for="supplementary_file_type" class="text-sm font-semibold text-slate-900">
                                    Tipo de archivos complementarios (opcional)
                                </label>
                                <select
                                    id="supplementary_file_type"
                                    name="supplementary_file_type"
                                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                    <option value="{{ \App\Models\BookFile::TYPE_IMAGE_ASSETS }}" @selected(old('supplementary_file_type') === \App\Models\BookFile::TYPE_IMAGE_ASSETS)>
                                        Paquete de imágenes / ilustraciones
                                    </option>
                                    <option value="{{ \App\Models\BookFile::TYPE_REFERENCE_DOC }}" @selected(old('supplementary_file_type') === \App\Models\BookFile::TYPE_REFERENCE_DOC)>
                                        Documento de referencia / maqueta PDF
                                    </option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="supplementary_files" class="text-sm font-semibold text-slate-900">
                                    Adjuntar archivos de apoyo (opcional)
                                </label>
                                <input
                                    type="file"
                                    id="supplementary_files"
                                    name="supplementary_files[]"
                                    multiple
                                    accept=".docx,.doc,.idml,.epub,.pdf,.zip"
                                    class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-3 py-2.5 text-sm text-slate-800 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-800 hover:file:bg-slate-200 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                >
                                @error('supplementary_files.*')
                                    <p class="text-sm font-medium text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="client_notes" class="text-sm font-semibold text-slate-900">
                                Notas para el equipo de producción (opcional)
                            </label>
                            <span id="client-notes-hint" class="text-xs text-slate-600">
                                Indica fechas límite de publicación, particularidades de tablas, fórmulas o requerimientos de distribución.
                            </span>
                            <textarea
                                id="client_notes"
                                name="client_notes"
                                rows="3"
                                aria-describedby="client-notes-hint"
                                class="omniread-input w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                            >{{ old('client_notes') }}</textarea>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Form submission bar --}}
            <div class="flex flex-col-reverse items-stretch justify-between gap-4 sm:flex-row sm:items-center">
                <p class="text-xs leading-relaxed text-slate-600">
                    Al enviar este formulario, los archivos quedan protegidos bajo acceso restringido exclusivo para tu cuenta y el equipo editorial de OmniRead Studio.
                </p>

                <button
                    type="submit"
                    id="submit-book-btn"
                    class="inline-flex min-h-12 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-indigo-700 px-7 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                >
                    <span>Enviar manuscrito a OmniRead Studio</span>
                </button>
            </div>
        </form>
    @push('scripts')
    <script>
        (() => {
            const MAX_BYTES = 250 * 1024 * 1024;
            const ALLOWED_EXTENSIONS = @json($allowedExtensions);

            const form = document.getElementById('manuscript-upload-form');
            const submitBtn = document.getElementById('submit-book-btn');
            const announcer = document.getElementById('form-live-announcer');
            const errorSummary = document.getElementById('error-summary');

            if (errorSummary) {
                errorSummary.focus();
            }

            const announce = (message) => {
                if (!announcer) {
                    return;
                }
                announcer.textContent = '';
                window.setTimeout(() => {
                    announcer.textContent = message;
                }, 150);
            };

            const formatBytes = (bytes) => {
                if (bytes < 1024) {
                    return `${bytes} B`;
                }
                if (bytes < 1024 * 1024) {
                    return `${(bytes / 1024).toFixed(1)} KB`;
                }
                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            };

            @if ($isPublisher)
            // 1. Editorial profile mode toggle (publisher view)
            const modeRadios = document.querySelectorAll('input[name="editorial_profile_mode"]');
            const existingPanel = document.getElementById('existing-profile-panel');
            const newPanel = document.getElementById('new-profile-panel');
            const existingSelect = document.getElementById('editorial_profile_id');
            const newBrandInput = document.getElementById('new_profile_brand');

            const syncProfilePanels = () => {
                const selected = document.querySelector('input[name="editorial_profile_mode"]:checked')?.value;
                const isExisting = selected === 'existing';
                const isNew = selected === 'new';

                if (existingPanel) {
                    existingPanel.hidden = !isExisting;
                }
                if (newPanel) {
                    newPanel.hidden = !isNew;
                }
                if (existingSelect) {
                    existingSelect.required = isExisting;
                }
                if (newBrandInput) {
                    newBrandInput.required = isNew;
                }

                const existingRadio = document.getElementById('profile_mode_existing');
                const newRadio = document.getElementById('profile_mode_new');
                if (existingRadio) {
                    existingRadio.setAttribute('aria-expanded', isExisting ? 'true' : 'false');
                }
                if (newRadio) {
                    newRadio.setAttribute('aria-expanded', isNew ? 'true' : 'false');
                }
            };

            modeRadios.forEach((radio) => {
                radio.addEventListener('change', syncProfilePanels);
            });
            syncProfilePanels();
            @endif

            // 2. Accessible Drag & Drop manuscript uploader
            const dropzone = document.getElementById('manuscript-dropzone');
            const fileInput = document.getElementById('manuscript');
            const preview = document.getElementById('manuscript-preview');
            const filenameEl = document.getElementById('manuscript-filename');
            const filesizeEl = document.getElementById('manuscript-filesize');
            const clearBtn = document.getElementById('manuscript-clear-btn');
            const fileErrorBox = document.getElementById('manuscript-client-error');
            const fileErrorText = document.getElementById('manuscript-client-error-text');

            const setFileError = (message) => {
                if (!fileInput || !fileErrorBox || !fileErrorText) {
                    return;
                }

                if (message) {
                    fileInput.setCustomValidity(message);
                    fileInput.setAttribute('aria-invalid', 'true');
                    fileErrorText.textContent = message;
                    fileErrorBox.hidden = false;
                    dropzone?.classList.add('border-red-700', 'bg-red-50/60');
                    announce(`Error de archivo: ${message}`);
                } else {
                    fileInput.setCustomValidity('');
                    fileInput.setAttribute('aria-invalid', 'false');
                    fileErrorText.textContent = '';
                    fileErrorBox.hidden = true;
                    dropzone?.classList.remove('border-red-700', 'bg-red-50/60');
                }
            };

            const validateAndRenderFile = (file) => {
                if (!file) {
                    if (preview) {
                        preview.hidden = true;
                    }
                    setFileError('');
                    return false;
                }

                const ext = file.name.includes('.')
                    ? file.name.split('.').pop().toLowerCase()
                    : '';

                if (!ALLOWED_EXTENSIONS.includes(ext)) {
                    if (preview) {
                        preview.hidden = true;
                    }
                    setFileError(`Formato .${ext || 'desconocido'} no permitido. Usa: ${ALLOWED_EXTENSIONS.map((e) => `.${e}`).join(', ')}.`);
                    return false;
                }

                if (file.size > MAX_BYTES) {
                    if (preview) {
                        preview.hidden = true;
                    }
                    setFileError(`El archivo pesa ${formatBytes(file.size)} y excede el límite de 250 MB.`);
                    return false;
                }

                setFileError('');
                if (filenameEl) {
                    filenameEl.textContent = file.name;
                }
                if (filesizeEl) {
                    filesizeEl.textContent = `${formatBytes(file.size)} · Listo para carga privada`;
                }
                if (preview) {
                    preview.hidden = false;
                }

                announce(`Archivo seleccionado: ${file.name}, ${formatBytes(file.size)}.`);
                return true;
            };

            if (fileInput) {
                fileInput.addEventListener('change', () => {
                    validateAndRenderFile(fileInput.files?.[0] ?? null);
                });
            }

            if (clearBtn && fileInput) {
                clearBtn.addEventListener('click', () => {
                    fileInput.value = '';
                    validateAndRenderFile(null);
                    announce('Archivo eliminado. Puedes seleccionar otro manuscrito.');
                    fileInput.focus();
                });
            }

            if (dropzone && fileInput) {
                const highlight = (active) => {
                    dropzone.classList.toggle('border-indigo-700', active);
                    dropzone.classList.toggle('bg-indigo-50', active);
                };

                ['dragenter', 'dragover'].forEach((eventName) => {
                    dropzone.addEventListener(eventName, (event) => {
                        event.preventDefault();
                        highlight(true);
                    });
                });

                ['dragleave', 'drop'].forEach((eventName) => {
                    dropzone.addEventListener(eventName, (event) => {
                        event.preventDefault();
                        highlight(false);
                    });
                });

                dropzone.addEventListener('drop', (event) => {
                    const droppedFiles = event.dataTransfer?.files;
                    if (!droppedFiles || droppedFiles.length === 0) {
                        return;
                    }

                    const file = droppedFiles[0];
                    if (typeof DataTransfer !== 'undefined') {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        fileInput.files = dt.files;
                    }

                    validateAndRenderFile(file);
                });
            }

            // 3. Synchronize aria-invalid and aria-describedby with :user-invalid (with fallback)
            const linkError = (el, shown) => {
                const errorId = el.dataset.error;
                if (!errorId) {
                    return;
                }
                const ids = (el.getAttribute('aria-describedby') || '')
                    .split(/\s+/)
                    .filter((id) => id && id !== errorId);
                if (shown) {
                    ids.push(errorId);
                }
                if (ids.length > 0) {
                    el.setAttribute('aria-describedby', ids.join(' '));
                } else {
                    el.removeAttribute('aria-describedby');
                }
            };

            const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports('selector(:user-invalid)');
            const dirtyFields = new WeakSet();

            const syncFieldAria = (el, onBlur = false) => {
                if (!el.matches?.('input.omniread-input, select.omniread-input, textarea.omniread-input')) {
                    return;
                }

                let isInvalid = false;

                if (supportsUserInvalid) {
                    isInvalid = el.matches(':user-invalid');
                } else if (dirtyFields.has(el) || onBlur) {
                    isInvalid = !el.validity.valid;
                    el.classList.toggle('user-invalid-fallback', isInvalid);
                    el.classList.toggle('user-valid-fallback', !isInvalid);
                }

                el.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
                linkError(el, isInvalid);
            };

            if (form) {
                form.addEventListener('blur', (event) => {
                    dirtyFields.add(event.target);
                    syncFieldAria(event.target, true);
                }, true);

                form.addEventListener('input', (event) => {
                    syncFieldAria(event.target, false);
                });

                form.addEventListener('invalid', (event) => {
                    dirtyFields.add(event.target);
                    syncFieldAria(event.target, true);

                    if (event.target === fileInput && !fileInput.files?.length) {
                        setFileError('Debes seleccionar o arrastrar el archivo principal del manuscrito.');
                    }
                }, true);

                form.addEventListener('submit', () => {
                    if (form.checkValidity() && submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Subiendo manuscrito de forma segura...';
                    }
                });
            }
        })();
    </script>
    @endpush
</x-layouts.app>
