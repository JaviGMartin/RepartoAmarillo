@if (filament()->getCurrentPanel()?->getId() === 'tienda' && auth()->check())
    @php
        $user = auth()->user();
        $user->loadMissing([
            'shops' => fn ($q) => $q->with('hub')->orderBy('shops.name'),
        ]);
        $shops = $user->shops;
        $shopCount = $shops->count();
        $activeId = \App\Support\TiendaActiveShop::resolveActiveShopId($user);
        $shop = $activeId !== null ? $shops->firstWhere('id', $activeId) : null;
        if ($shop !== null) {
            $shop->loadMissing('hub');
        }
    @endphp

    @if ($shop)
        <div class="flex flex-wrap items-center gap-3">
            <span
                class="inline-flex max-w-[min(100%,18rem)] items-center gap-1 rounded-md bg-success-50 px-2 py-1 text-xs font-medium text-success-700 ring-1 ring-inset ring-success-600/20 dark:bg-success-400/10 dark:text-success-400 dark:ring-success-400/20"
            >
                <span class="shrink-0">Conectado a:</span>
                <strong class="truncate font-semibold">{{ $shop->name }}</strong>
                @if ($shop->hub)
                    <span class="hidden shrink-0 sm:inline">({{ $shop->hub->name }})</span>
                @endif
            </span>

            @if ($shopCount > 1)
                <form
                    method="POST"
                    action="{{ route('tienda.context.active-shop') }}"
                    class="flex items-center gap-2"
                >
                    @csrf
                    <label for="topbar-active-shop" class="sr-only">Cambiar tienda activa</label>
                    <select
                        name="shop_id"
                        id="topbar-active-shop"
                        onchange="this.form.submit()"
                        class="fi-select-input max-w-[10rem] rounded-lg border border-gray-300 bg-white py-1.5 ps-2 pe-7 text-xs text-gray-950 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    >
                        @foreach ($shops as $s)
                            <option value="{{ $s->id }}" @selected((int) $s->id === (int) $shop->id)>
                                {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    @endif
@endif
