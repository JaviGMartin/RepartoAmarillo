@php
    /** @var \App\Models\ShopSession $session */
    $orders = $session->orders()->orderBy('id')->get();
    $pending = $session->orders()->pendingShopSettlement();
    $pendingCount = $pending->count();
    $pendingProduct = (float) $pending->sum('product_price');
    $totalProduct = (float) $session->deliveredOrders()->sum('product_price');
    $totalGrand = (float) $session->deliveredOrders()->get()->sum(fn ($o) => (float) $o->product_price + (float) $o->delivery_fee);
@endphp

<div class="space-y-4 text-sm text-gray-900 dark:text-gray-100">
    <dl class="grid grid-cols-2 gap-2 text-xs">
        <dt class="text-gray-500">Tienda</dt>
        <dd class="font-medium">{{ $session->shop->name }}</dd>
        <dt class="text-gray-500">Apertura / cierre</dt>
        <dd>
            {{ $session->opened_at->format('d/m/Y H:i') }}
            —
            {{ $session->closed_at?->format('d/m/Y H:i') ?? '—' }}
        </dd>
        <dt class="text-gray-500">Pedidos en la sesión</dt>
        <dd>{{ $orders->count() }}</dd>
        <dt class="text-gray-500">Total producto (entregados)</dt>
        <dd class="font-semibold tabular-nums">{{ number_format($totalProduct, 2, ',', '.') }} €</dd>
        <dt class="text-gray-500">Total pedido prod.+envío (entregados)</dt>
        <dd class="tabular-nums">{{ number_format($totalGrand, 2, ',', '.') }} €</dd>
        <dt class="text-gray-500">Pendiente liquidar (prod.)</dt>
        <dd class="font-semibold text-amber-800 dark:text-amber-200 tabular-nums">
            {{ $pendingCount }} pedido(s) · {{ number_format($pendingProduct, 2, ',', '.') }} €
        </dd>
        @if ($session->admin_settled_at)
            <dt class="text-gray-500">Liquidado en administración</dt>
            <dd>
                {{ $session->admin_settled_at->format('d/m/Y H:i') }}
                @if ($session->adminSettledBy)
                    ({{ $session->adminSettledBy->name }})
                @endif
            </dd>
        @endif
    </dl>

    @if ($orders->isNotEmpty())
        <div class="max-h-48 overflow-y-auto rounded border border-gray-200 dark:border-white/10">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="p-2">Id</th>
                        <th class="p-2">Cliente</th>
                        <th class="p-2">Pago</th>
                        <th class="p-2 text-end">Producto</th>
                        <th class="p-2">Liquid.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr class="border-t border-gray-100 dark:border-white/5">
                            <td class="p-2">{{ $order->id }}</td>
                            <td class="p-2">{{ $order->customer_name }}</td>
                            <td class="p-2">{{ $order->payment_method->label() }}</td>
                            <td class="p-2 text-end tabular-nums">{{ number_format((float) $order->product_price, 2, ',', '.') }} €</td>
                            <td class="p-2">
                                @if ($order->shop_settled_at)
                                    <span class="text-success-600">Sí</span>
                                @else
                                    <span class="text-warning-600">No</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
