<x-filament-panels::page>
    @php
        $t = $this->getTreasurySummary();
    @endphp

    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Recaudación bruta</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ $t['gross_display'] }}</p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Total cobrado al cliente (producto + envío, efectivo/datáfono).</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Fondo de comercios</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ $t['shop_fund_display'] }}</p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Parte del cobro que corresponde al importe de producto (a devolver).</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Base de reparto</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ $t['base_display'] }}</p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Importe neto sobre el que se reparten empresa y repartidor (≈ envío cobrado).</p>
        </div>
    </div>

    <div class="flex flex-col gap-y-6">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
