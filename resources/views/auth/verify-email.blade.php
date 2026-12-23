<x-layouts.app title="Verifica tu correo" max-width="max-w-lg">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 flex flex-col gap-1.5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Verifica tu correo electrónico
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Antes de continuar, revisa tu bandeja de entrada y haz clic en el enlace de verificación que enviamos a
                <strong class="font-semibold text-slate-900">{{ auth()->user()->email }}</strong>.
            </p>
            <p class="text-sm leading-relaxed text-slate-600">
                Si no recibiste el correo, puedes solicitar un nuevo enlace.
            </p>
        </div>

        <div class="flex flex-col gap-3">
            <form action="{{ route('verification.send') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-6 py-3 text-base font-semibold text-white shadow-xs transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
                >
                    Reenviar enlace de verificación
                </button>
            </form>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                    Cerrar sesión
                </button>
            </form>
        </div>
    </section>
</x-layouts.app>
