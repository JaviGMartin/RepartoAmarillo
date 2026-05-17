<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo liquidación sesión {{ $session->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 8px; }
        .muted { color: #555; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; }
        th { background: #f3f3f3; font-size: 10px; }
        .right { text-align: right; }
        .totals { margin-top: 14px; width: 55%; margin-left: auto; }
        .totals td { border: none; padding: 4px 6px; }
        .signt { margin-top: 36px; border-top: 1px solid #333; padding-top: 6px; width: 42%; display: inline-block; vertical-align: top; }
        .sign-spacer { display: inline-block; width: 10%; }
    </style>
</head>
<body>
    <h1>Recibo — liquidación con tienda (sesión)</h1>
    <p class="muted">
        Generado el {{ now()->format('d/m/Y H:i') }} · Reparto Amarillo — administración
    </p>

    <p>
        <strong>Tienda:</strong> {{ $session->shop->name }}<br>
        @if ($session->shop->hub)
            <strong>Núcleo:</strong> {{ $session->shop->hub->name }}<br>
        @endif
        <strong>Sesión n.º:</strong> {{ $session->id }}<br>
        <strong>Apertura:</strong> {{ $session->opened_at->format('d/m/Y H:i') }}<br>
        <strong>Cierre:</strong> {{ $session->closed_at?->format('d/m/Y H:i') ?? '—' }}
    </p>

    <h2 style="font-size: 12px; margin: 16px 0 6px;">Pedidos pendientes de liquidar (importe tienda = producto)</h2>
    @if ($pendingOrders->isEmpty())
        <p class="muted">No hay pedidos pendientes de liquidar en esta sesión.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Pago</th>
                    <th class="right">Producto (€)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pendingOrders as $o)
                    <tr>
                        <td>{{ $o->id }}</td>
                        <td>{{ $o->customer_name }}</td>
                        <td>{{ $o->payment_method->label() }}</td>
                        <td class="right">{{ number_format((float) $o->product_price, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="margin-top: 8px;">
            <strong>Total a liquidar (producto):</strong>
            {{ number_format($pendingTotal, 2, ',', '.') }} €
        </p>
    @endif

    <h2 style="font-size: 12px; margin: 16px 0 6px;">Todos los pedidos de la sesión (información)</h2>
    <table>
        <thead>
            <tr>
                <th>Pedido</th>
                <th>Cliente</th>
                <th>Estado</th>
                <th>Pago</th>
                <th class="right">Producto</th>
                <th class="right">Total pedido</th>
                <th>Liquid. tienda</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $o)
                <tr>
                    <td>{{ $o->id }}</td>
                    <td>{{ $o->customer_name }}</td>
                    <td>{{ $o->status->label() }}</td>
                    <td>{{ $o->payment_method->label() }}</td>
                    <td class="right">{{ number_format((float) $o->product_price, 2, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) $o->product_price + (float) $o->delivery_fee, 2, ',', '.') }}</td>
                    <td>{{ $o->shop_settled_at ? $o->shop_settled_at->format('d/m/Y H:i') : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($session->admin_settled_at)
        <p style="margin-top: 12px;" class="muted">
            Sesión marcada como liquidada en administración el {{ $session->admin_settled_at->format('d/m/Y H:i') }}
            @if ($session->adminSettledBy)
                por {{ $session->adminSettledBy->name }}
            @endif
        </p>
    @endif

    <div style="margin-top: 28px;">
        <div class="signt">
            Firma y sello<br>
            <span class="muted">Reparto Amarillo — plataforma</span>
        </div>
        <span class="sign-spacer"></span>
        <div class="signt">
            Firma y sello<br>
            <span class="muted">{{ $session->shop->name }} — establecimiento</span>
        </div>
    </div>
</body>
</html>
