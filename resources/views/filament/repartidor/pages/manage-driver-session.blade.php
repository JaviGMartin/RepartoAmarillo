<x-filament-panels::page>
    @php
        /** @var \App\Filament\Repartidor\Pages\ManageDriverSession $this */
        $open = $this->getOpenSession();
    @endphp

    @if ($open === null)
        <div class="mx-auto w-full max-w-xl px-2">
            <div
                class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm ring-1 ring-gray-950/5 dark:border-white/10 dark:bg-gray-900 dark:ring-white/10"
            >
                <div
                    class="pointer-events-none absolute inset-x-0 -top-24 h-48 bg-gradient-to-b from-primary-400/15 via-primary-500/5 to-transparent dark:from-primary-400/10 dark:via-primary-500/[0.07]"
                ></div>

                <div class="relative px-6 pb-8 pt-10 sm:px-10 sm:pb-10 sm:pt-12">
                    <div class="flex flex-col items-center text-center">
                        <div
                            class="flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-100 text-primary-600 shadow-inner dark:bg-primary-500/20 dark:text-primary-300"
                            aria-hidden="true"
                        >
                            <svg
                                class="h-8 w-8"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.5"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                                />
                            </svg>
                        </div>

                        <p class="mt-6 text-sm font-medium text-primary-700 dark:text-primary-400">
                            Sin turno abierto
                        </p>
                        <h2
                            class="mt-2 max-w-md text-xl font-semibold leading-snug tracking-tight text-gray-900 dark:text-white sm:text-2xl"
                        >
                            Abre un turno para gestionar pedidos
                        </h2>
                        <p
                            class="mt-3 max-w-md text-sm leading-relaxed text-gray-600 dark:text-gray-400"
                        >
                            Usa el botón <strong class="font-medium text-gray-800 dark:text-gray-200">Abrir turno</strong>
                            en la barra superior. Mientras el turno esté cerrado, puedes ver
                            <strong class="font-medium text-gray-800 dark:text-gray-200">Historial de turnos</strong>
                            y
                            <strong class="font-medium text-gray-800 dark:text-gray-200">Mis liquidaciones</strong>.
                            La administración solo podrá asignarte pedidos si tienes un turno abierto.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="mx-auto max-w-2xl space-y-6">
            <x-filament::section>
                <x-slot name="heading">Turno en curso</x-slot>
                <x-slot name="description">
                    Abierto el {{ $open->opened_at->format('d/m/Y H:i') }}
                </x-slot>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Los pedidos que aceptes o que te asignen desde administración quedarán vinculados a este turno.
                    Para cerrar el turno, usa <strong class="font-medium text-gray-800 dark:text-gray-200">Cerrar turno</strong>
                    en la barra superior. Luego podrás revisar los pedidos en
                    <strong class="font-medium text-gray-800 dark:text-gray-200">Historial de turnos</strong>.
                </p>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
