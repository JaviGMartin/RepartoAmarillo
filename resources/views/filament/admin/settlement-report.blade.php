<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 8px; }
        .meta { margin-bottom: 16px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; }
        td.num { text-align: right; }
    </style>
</head>
<body>
    <h1>Liquidación por periodo — repartidores</h1>
    <div class="meta">
        @if (! empty($reference))
            Referencia: {{ $reference }}
            ·
        @endif
        Periodo de liquidación: {{ $start->format('d/m/Y H:i') }} — {{ $end->format('d/m/Y H:i') }}
        · Generado {{ now()->format('d/m/Y H:i') }}
    </div>
    @if (! empty($driverLine))
        <p class="meta"><strong>Repartidor:</strong> {{ $driverLine }}</p>
    @endif
    @if (! empty($ackLine))
        <p class="meta"><strong>Confirmación de recepción:</strong> {{ $ackLine }}</p>
    @endif
    <table>
        <thead>
            <tr>
                <th>Repartidor</th>
                <th class="num">Pedidos entregados</th>
                <th class="num">Total repartidor (€)</th>
                <th class="num">Total empresa (€)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['delivered'] }}</td>
                    <td class="num">{{ number_format((float) ($row['repartidor'] ?? 0), 2, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) ($row['empresa'] ?? 0), 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">No hay pedidos pendientes de liquidación en este periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
