<div class="flex flex-wrap items-center justify-center gap-3">
    @if (\App\Models\DriverSession::activeForUserId((int) auth()->id()) === null)
        <button
            type="button"
            wire:click="open"
            wire:loading.attr="disabled"
            class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-500 focus-visible:outline focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="open">Abrir turno</span>
            <span wire:loading wire:target="open">Abriendo…</span>
        </button>
    @else
        <button
            type="button"
            wire:click="close"
            wire:loading.attr="disabled"
            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-800 shadow-sm transition hover:bg-gray-50 dark:border-white/20 dark:bg-gray-900 dark:text-white dark:hover:bg-gray-800"
        >
            <span wire:loading.remove wire:target="close">Cerrar turno</span>
            <span wire:loading wire:target="close">Cerrando…</span>
        </button>
        <a
            href="{{ route('filament.repartidor.resources.pedidos.index') }}"
            class="inline-flex items-center justify-center rounded-lg bg-primary-600/10 px-4 py-2.5 text-sm font-semibold text-primary-700 ring-1 ring-inset ring-primary-600/25 hover:bg-primary-600/15 dark:text-primary-300 dark:ring-primary-400/30"
        >
            Ir a pedidos
        </a>
    @endif
</div>
