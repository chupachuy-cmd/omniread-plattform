<x-layouts.app title="Iniciar sesión" max-width="max-w-lg">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 flex flex-col gap-1.5">
            <h1 id="login-heading" class="text-2xl font-bold tracking-tight text-slate-900">
                Iniciar sesión
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Accede al portal de recepción de manuscritos y seguimiento editorial de OmniRead Studio.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 text-sm font-medium text-red-900">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST" aria-labelledby="login-heading" class="flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label for="email" class="text-sm font-semibold text-slate-900">
                    Correo electrónico <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="username"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="text-sm font-semibold text-slate-900">
                        Contraseña <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <button
                        type="button"
                        id="toggle-password-btn"
                        aria-pressed="false"
                        aria-controls="password"
                        class="text-xs font-semibold text-indigo-700 underline-offset-2 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                        Mostrar contraseña
                    </button>
                </div>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    enterkeyhint="done"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div class="flex items-center gap-2.5">
                <input
                    type="checkbox"
                    id="remember"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                    class="size-4 rounded border-slate-400 accent-indigo-700 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                <label for="remember" class="text-sm text-slate-700">Mantener sesión iniciada</label>
            </div>

            <button
                type="submit"
                class="mt-2 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-6 py-3 text-base font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
            >
                Entrar al portal
            </button>
        </form>

        <p class="mt-4 text-center text-sm">
            <a
                href="{{ route('password.request') }}"
                class="font-semibold text-indigo-700 underline-offset-2 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
            >
                ¿Olvidaste tu contraseña?
            </a>
        </p>

        <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
            ¿Aún no tienes cuenta de cliente?
            <a
                href="{{ route('register') }}"
                class="font-semibold text-indigo-700 underline-offset-2 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
            >
                Regístrate como autor o editorial
            </a>
        </p>
    </section>

    @push('scripts')
        <script>
            (() => {
                const toggleBtn = document.getElementById('toggle-password-btn');
                const passwordInput = document.getElementById('password');
                if (!toggleBtn || !passwordInput) {
                    return;
                }
                toggleBtn.addEventListener('click', () => {
                    const showing = passwordInput.type === 'text';
                    passwordInput.type = showing ? 'password' : 'text';
                    toggleBtn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                    toggleBtn.textContent = showing ? 'Mostrar contraseña' : 'Ocultar contraseña';
                });
            })();
        </script>
    @endpush
</x-layouts.app>
