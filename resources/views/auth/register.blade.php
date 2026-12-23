<x-layouts.app title="Crear cuenta" max-width="max-w-xl">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 flex flex-col gap-1.5">
            <h1 id="register-heading" class="text-2xl font-bold tracking-tight text-slate-900">
                Crear cuenta de cliente
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Elige el perfil que mejor se adapte a tu flujo de trabajo para producir libros electrónicos EPUB 3 accesibles.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 text-sm text-red-900">
                <p class="font-bold">Revisa los siguientes campos:</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" aria-labelledby="register-heading" class="flex flex-col gap-5">
            @csrf

            <fieldset class="flex flex-col gap-3">
                <legend class="text-sm font-semibold text-slate-900">
                    Tipo de cliente <span class="text-red-700" aria-hidden="true">*</span>
                </legend>
                @php($selectedType = old('client_type', \App\Models\User::CLIENT_TYPE_AUTHOR_SIMPLE))
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label
                        for="type_author_simple"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 bg-slate-50/70 p-4 transition hover:border-indigo-400 has-checked:border-indigo-700 has-checked:bg-indigo-50 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-indigo-700"
                    >
                        <input
                            type="radio"
                            id="type_author_simple"
                            name="client_type"
                            value="{{ \App\Models\User::CLIENT_TYPE_AUTHOR_SIMPLE }}"
                            @checked($selectedType === \App\Models\User::CLIENT_TYPE_AUTHOR_SIMPLE)
                            class="mt-1 size-4 shrink-0 accent-indigo-700"
                        >
                        <span class="flex flex-col gap-0.5">
                            <span class="text-sm font-semibold text-slate-900">Autor / Cliente Exprés</span>
                            <span class="text-xs text-slate-600">Formulario ultra simplificado para enviar manuscritos individuales.</span>
                        </span>
                    </label>

                    <label
                        for="type_publisher"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 bg-slate-50/70 p-4 transition hover:border-indigo-400 has-checked:border-indigo-700 has-checked:bg-indigo-50 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-indigo-700"
                    >
                        <input
                            type="radio"
                            id="type_publisher"
                            name="client_type"
                            value="{{ \App\Models\User::CLIENT_TYPE_PUBLISHER }}"
                            @checked($selectedType === \App\Models\User::CLIENT_TYPE_PUBLISHER)
                            class="mt-1 size-4 shrink-0 accent-indigo-700"
                        >
                        <span class="flex flex-col gap-0.5">
                            <span class="text-sm font-semibold text-slate-900">Editorial con catálogo</span>
                            <span class="text-xs text-slate-600">Gestión de perfiles editoriales, CSS, ONIX y colecciones.</span>
                        </span>
                    </label>
                </div>
            </fieldset>

            <div class="flex flex-col gap-1.5">
                <label for="name" class="text-sm font-semibold text-slate-900">
                    Nombre completo <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autocomplete="name"
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div id="organization-field" class="flex flex-col gap-1.5" @if ($selectedType !== \App\Models\User::CLIENT_TYPE_PUBLISHER) hidden @endif>
                <label for="organization_name" class="text-sm font-semibold text-slate-900">
                    Nombre de la editorial u organización <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="organization_name"
                    name="organization_name"
                    value="{{ old('organization_name') }}"
                    autocomplete="organization"
                    @if ($selectedType === \App\Models\User::CLIENT_TYPE_PUBLISHER) required @endif
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div class="flex flex-col gap-1.5 sm:col-span-2">
                    <label for="email" class="text-sm font-semibold text-slate-900">
                        Correo electrónico <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="country_code" class="text-sm font-semibold text-slate-900">
                        País (ISO)
                    </label>
                    <input
                        type="text"
                        id="country_code"
                        name="country_code"
                        value="{{ old('country_code', 'MX') }}"
                        maxlength="2"
                        placeholder="MX"
                        autocorrect="off"
                        spellcheck="false"
                        class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base uppercase text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-semibold text-slate-900">
                        Contraseña <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <span id="password-hint" class="text-xs text-slate-600">Mínimo 8 caracteres.</span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        aria-describedby="password-hint"
                        class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password_confirmation" class="text-sm font-semibold text-slate-900">
                        Confirmar contraseña <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <span class="text-xs text-slate-600">Repite la contraseña elegida.</span>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                </div>
            </div>

            <button
                type="submit"
                class="mt-2 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-6 py-3 text-base font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
            >
                Crear cuenta y continuar
            </button>
        </form>

        <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
            ¿Ya tienes una cuenta?
            <a
                href="{{ route('login') }}"
                class="font-semibold text-indigo-700 underline-offset-2 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
            >
                Inicia sesión aquí
            </a>
        </p>
    </section>

    @push('scripts')
        <script>
            (() => {
                const radios = document.querySelectorAll('input[name="client_type"]');
                const orgWrap = document.getElementById('organization-field');
                const orgInput = document.getElementById('organization_name');

                const syncOrg = () => {
                    const isPublisher = document.querySelector('input[name="client_type"]:checked')?.value === 'publisher';
                    if (orgWrap) {
                        orgWrap.hidden = !isPublisher;
                    }
                    if (orgInput) {
                        orgInput.required = isPublisher;
                    }
                };

                radios.forEach((radio) => radio.addEventListener('change', syncOrg));
                syncOrg();
            })();
        </script>
    @endpush
</x-layouts.app>
