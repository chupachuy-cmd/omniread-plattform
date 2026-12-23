<x-layouts.app :title="'Nueva cotización — '.$book->title" max-width="max-w-3xl">
    <div class="mb-6">
        <a
            href="{{ route('books.show', $book) }}"
            class="text-sm font-semibold text-indigo-700 underline-offset-2 hover:underline"
        >
            ← Volver al proyecto
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Generar cotización</h1>
        <p class="mt-1 text-sm text-slate-600">
            Proyecto #{{ $book->id }} · {{ $book->title }} · {{ $book->author }}
        </p>
    </div>

    @error('book')
        <p class="mb-4 rounded-xl border border-red-300 bg-red-50 p-3 text-sm font-medium text-red-800">{{ $message }}</p>
    @enderror

    <form action="{{ route('orders.store', $book) }}" method="POST" class="flex flex-col gap-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <fieldset class="flex flex-col gap-4">
            <legend class="text-base font-semibold text-slate-900">Concepto</legend>

            <div class="flex flex-col gap-1.5">
                <label for="item-description" class="text-xs font-semibold text-slate-800">
                    Descripción <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="item-description"
                    name="items[0][description]"
                    value="{{ old('items.0.description', 'Producción EPUB 3 accesible — '.$book->title) }}"
                    required
                    class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                @error('items.0.description')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="item-quantity" class="text-xs font-semibold text-slate-800">Cantidad</label>
                    <input
                        type="number"
                        id="item-quantity"
                        name="items[0][quantity]"
                        value="{{ old('items.0.quantity', 1) }}"
                        min="1"
                        required
                        class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                    @error('items.0.quantity')
                        <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="item-unit-price" class="text-xs font-semibold text-slate-800">
                        Precio unitario ({{ config('billing.currency') }}) <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="number"
                        id="item-unit-price"
                        name="items[0][unit_price]"
                        value="{{ old('items.0.unit_price') }}"
                        min="0"
                        step="0.01"
                        required
                        class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                    >
                    @error('items.0.unit_price')
                        <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <legend class="text-base font-semibold text-slate-900">Condiciones</legend>

            <div class="flex flex-col gap-1.5">
                <label for="order-tax" class="text-xs font-semibold text-slate-800">Impuestos (opcional)</label>
                <input
                    type="number"
                    id="order-tax"
                    name="tax_total"
                    value="{{ old('tax_total', 0) }}"
                    min="0"
                    step="0.01"
                    class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                @error('tax_total')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="order-valid-until" class="text-xs font-semibold text-slate-800">Vigente hasta</label>
                <input
                    type="date"
                    id="order-valid-until"
                    name="valid_until"
                    value="{{ old('valid_until', now()->addDays(7)->toDateString()) }}"
                    class="min-h-11 w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >
                @error('valid_until')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1.5 sm:col-span-2">
                <label for="order-notes" class="text-xs font-semibold text-slate-800">Notas para el cliente</label>
                <textarea
                    id="order-notes"
                    name="notes"
                    rows="3"
                    class="w-full rounded-xl border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                >{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </fieldset>

        <button
            type="submit"
            class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-950"
        >
            Emitir cotización
        </button>
    </form>
</x-layouts.app>
