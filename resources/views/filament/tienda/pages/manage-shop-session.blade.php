<x-filament-panels::page>
    @php
        /** @var \App\Filament\Tienda\Pages\ManageShopSession $this */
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
                                    d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"
                                />
                            </svg>
                        </div>

                        <p class="mt-6 text-sm font-medium text-primary-700 dark:text-primary-400">
                            Sesión cerrada
                        </p>
                        <h2
                            class="mt-2 max-w-md text-xl font-semibold leading-snug tracking-tight text-gray-900 dark:text-white sm:text-2xl"
                        >
                            Abra la sesión para trabajar con pedidos
                        </h2>
                        <p
                            class="mt-3 max-w-md text-sm leading-relaxed text-gray-600 dark:text-gray-400"
                        >
                            Puede usar el resto del panel (inicio, datos de la tienda, historial de sesiones) con normalidad.
                            Solo necesita una sesión abierta al entrar en <strong class="font-medium text-gray-800 dark:text-gray-200">Pedidos</strong>.
                        </p>

                        <div
                            class="mt-8 w-full max-w-sm rounded-xl bg-gray-50 px-4 py-3 text-center text-xs leading-relaxed text-gray-600 dark:bg-white/5 dark:text-gray-300"
                        >
                            Use el botón <strong class="font-medium">Abrir sesión</strong> del recuadro
                            <strong class="font-medium">Sesión</strong>, en la parte inferior del menú lateral.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="mx-auto max-w-2xl space-y-6">
            <x-filament::section>
                <x-slot name="heading">Hay una sesión abierta</x-slot>
                <x-slot name="description">
                    Abierto el {{ $open->opened_at->format('d/m/Y H:i') }}
                    @if ($open->openedBy)
                        por {{ $open->openedBy->name }}
                    @endif
                </x-slot>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Mientras la sesión siga abierta, en <strong class="font-medium text-gray-800 dark:text-gray-200">Pedidos</strong>
                    se registrarán ventas asociadas a ella. Para cerrarla, use <strong class="font-medium">Cerrar sesión</strong>
                    en el mismo recuadro <strong class="font-medium">Sesión</strong> del menú lateral.
                </p>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
