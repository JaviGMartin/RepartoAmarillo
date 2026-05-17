<x-filament-panels::page>
    <div class="mx-auto max-w-lg space-y-6">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Tienes varias tiendas asignadas. Elige con cuál trabajar en esta sesión.
        </p>
        <form
            method="POST"
            action="{{ route('tienda.context.active-shop') }}"
            class="space-y-4"
        >
            @csrf
            <input type="hidden" name="return_to" value="dashboard" />
            <div>
                <label
                    for="shop_id"
                    class="mb-2 block text-sm font-medium text-gray-950 dark:text-white"
                >Tienda</label>
                <select
                    name="shop_id"
                    id="shop_id"
                    required
                    class="fi-select-input block w-full rounded-lg border border-gray-300 bg-white py-2 ps-3 pe-8 text-sm text-gray-950 transition duration-75 focus:border-primary-600 focus:ring-1 focus:ring-inset focus:ring-primary-600 disabled:bg-gray-50 disabled:text-gray-500 disabled:opacity-70 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-primary-400 dark:disabled:bg-transparent"
                >
                    @foreach (auth()->user()->shops()->orderBy('shops.name')->get() as $shop)
                        <option value="{{ $shop->id }}">{{ $shop->name }}</option>
                    @endforeach
                </select>
            </div>
            <button
                type="submit"
                class="inline-flex items-center justify-center gap-x-1 rounded-lg border border-transparent bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm outline-none transition duration-75 hover:bg-primary-500 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:opacity-70 dark:focus-visible:ring-offset-gray-900"
            >
                Continuar
            </button>
        </form>
    </div>
</x-filament-panels::page>
