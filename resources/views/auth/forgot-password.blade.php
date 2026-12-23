<x-layouts.app title="Recuperar contraseña" max-width="max-w-lg">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 flex flex-col gap-1.5">
            <h1 id="forgot-heading" class="text-2xl font-bold tracking-tight text-slate-900">
                Recuperar contraseña
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Ingresa el correo de tu cuenta y te enviaremos un enlace para restablecer la contraseña.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 text-sm font-medium text-red-900">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" aria-labelledby="forgot-heading" class="flex flex-col gap-5">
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
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <button
                type="submit"
                class="mt-2 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-6 py-3 text-base font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
            >
                Enviar enlace
            </button>
        </form>

        <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
            <a
                href="{{ route('login') }}"
                class="font-semibold text-indigo-700 underline-offset-2 hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
            >
                Volver a iniciar sesión
            </a>
        </p>
    </section>
</x-layouts.app>
