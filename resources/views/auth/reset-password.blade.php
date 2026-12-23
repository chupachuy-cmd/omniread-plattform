<x-layouts.app title="Restablecer contraseña" max-width="max-w-lg">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 flex flex-col gap-1.5">
            <h1 id="reset-heading" class="text-2xl font-bold tracking-tight text-slate-900">
                Restablecer contraseña
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Define una nueva contraseña para tu cuenta de OmniRead Studio.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 text-sm font-medium text-red-900">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" aria-labelledby="reset-heading" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="flex flex-col gap-1.5">
                <label for="email" class="text-sm font-semibold text-slate-900">
                    Correo electrónico <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    autocomplete="username"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="password" class="text-sm font-semibold text-slate-900">
                    Nueva contraseña <span class="text-red-700" aria-hidden="true">*</span>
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
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="password_confirmation" class="text-sm font-semibold text-slate-900">
                    Confirmar contraseña <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    class="omniread-input min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
            </div>

            <button
                type="submit"
                class="mt-2 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-6 py-3 text-base font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
            >
                Actualizar contraseña
            </button>
        </form>
    </section>
</x-layouts.app>
