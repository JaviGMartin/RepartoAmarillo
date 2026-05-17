<div wire:poll.15s="$refresh" class="select-none">
    @if ($shop === null)
        <p class="text-center text-xs text-gray-500 dark:text-gray-400">Seleccione una tienda activa para gestionar la sesión.</p>
    @else
        <div
            class="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 via-white to-white p-3 shadow-sm ring-1 ring-amber-900/5 dark:border-amber-500/20 dark:from-amber-950/40 dark:via-gray-900 dark:to-gray-900 dark:ring-amber-400/10"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                        Sesión
                    </p>
                </div>
                @if ($session !== null && $isStale)
                    <span
                        class="shrink-0 rounded-md bg-amber-200/80 px-1.5 py-0.5 text-[10px] font-medium text-amber-950 dark:bg-amber-400/25 dark:text-amber-100"
                        title="Cierre esta sesión antes de abrir otra"
                    >
                        +24 h
                    </span>
                @endif
            </div>

            @if ($session === null)
                <p class="mt-3 text-xs leading-snug text-gray-600 dark:text-gray-400">
                    Abra una sesión para registrar pedidos de hoy. Al terminar la jornada, ciérrela aquí.
                </p>
                <button
                    type="button"
                    wire:click="openSession"
                    wire:loading.attr="disabled"
                    class="mt-3 flex w-full items-center justify-center rounded-lg bg-primary-600 px-3 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-500 focus-visible:outline focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60 dark:focus-visible:ring-offset-gray-900"
                >
                    <span wire:loading.remove wire:target="openSession">Abrir sesión</span>
                    <span wire:loading wire:target="openSession">Abriendo…</span>
                </button>
            @else
                <p class="mt-3 text-[10px] text-gray-500 dark:text-gray-400">
                    Apertura: {{ $session->opened_at->format('d/m/Y H:i') }}
                </p>

                <div
                    class="mt-3 flex items-baseline justify-between gap-2 rounded-lg border border-dashed border-amber-300/60 bg-amber-50/50 px-2 py-2 dark:border-amber-500/30 dark:bg-amber-950/20"
                >
                    <span
                        class="text-[10px] font-medium uppercase tracking-wide text-amber-900/80 dark:text-amber-200/90"
                    >
                        Ventas de producto (solo entregados)
                    </span>
                    <span class="text-lg font-semibold tabular-nums text-amber-950 dark:text-amber-100">
                        {{ number_format((float) $salesTotal, 2, ',', '.') }}&nbsp;€
                    </span>
                </div>

                <button
                    type="button"
                    wire:click="closeSession"
                    wire:loading.attr="disabled"
                    class="mt-3 flex w-full items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2.5 text-sm font-semibold text-red-700 shadow-sm transition hover:bg-red-50 dark:border-red-500/40 dark:bg-red-950/20 dark:text-red-200 dark:hover:bg-red-950/40"
                >
                    <span wire:loading.remove wire:target="closeSession">Cerrar sesión</span>
                    <span wire:loading wire:target="closeSession">Cerrando…</span>
                </button>
            @endif
        </div>
    @endif
</div>
