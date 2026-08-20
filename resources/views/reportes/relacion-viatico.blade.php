{{-- resources/views/reportes/relacion-viatico.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; }
        h1 { font-size: 18px; }
        h2 { font-size: 14px; margin-top: 20px; }
        .text-right { text-align: right; }
        .fotos img { max-width: 45%; margin-right: 4%; border: 1px solid #ccc; }
    </style>
</head>
<body>
    <h1>Rendición de viáticos — {{ $relacion->solicitud->codigo }}</h1>
    <p>
        Chofer: {{ $relacion->solicitud->chofer->nombres }} {{ $relacion->solicitud->chofer->apellidos }}<br>
        Vehículo: {{ $relacion->solicitud->vehiculo->placa }}<br>
        Ruta: {{ $relacion->solicitud->ruta->nombre ?? 'N/A' }}<br>
        Número de tarjeta: {{ $relacion->solicitud->numero_tarjeta }}
    </p>

    <h2>Detalle de gastos</h2>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Descripción</th>
                <th class="text-right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($relacion->gastos as $gasto)
                <tr>
                    <td>{{ $gasto->fecha_gasto->format('d/m/Y') }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $gasto->tipo_gasto)) }}</td>
                    <td>{{ $gasto->descripcion }}</td>
                    <td class="text-right">{{ number_format($gasto->monto, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Resumen por categoría</h2>
    <table>
        <thead>
            <tr>
                <th>Categoría</th>
                <th class="text-right">Precargado</th>
                <th class="text-right">Gastado</th>
                <th class="text-right">Diferencia</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($comparativo as $tipo => $datos)
                <tr>
                    <td>{{ ucfirst(str_replace('_', ' ', $tipo)) }}</td>
                    <td class="text-right">{{ $datos['precargado'] !== null ? number_format($datos['precargado'], 2) : '—' }}</td>
                    <td class="text-right">{{ number_format($datos['gastado'], 2) }}</td>
                    <td class="text-right">{{ $datos['diferencia'] !== null ? number_format($datos['diferencia'], 2) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Balance de tarjeta</h2>
    <p>
        Saldo inicial: {{ number_format($relacion->solicitud->saldo_tarjeta, 2) }}<br>
        Recargas: {{ number_format($relacion->solicitud->recargos_tarjeta, 2) }}<br>
        Total gastado: {{ number_format($relacion->total_gastado, 2) }}<br>
        <strong>Saldo restante: {{ number_format($relacion->saldo_restante, 2) }}</strong>
    </p>

    @if ($relacion->foto_saldo_inicial || $relacion->foto_saldo_final)
        <h2>Comprobantes de saldo</h2>
        <div class="fotos">
            @if ($relacion->foto_saldo_inicial)
                <img src="{{ storage_path('app/public/' . $relacion->foto_saldo_inicial) }}" alt="Saldo inicial">
            @endif
            @if ($relacion->foto_saldo_final)
                <img src="{{ storage_path('app/public/' . $relacion->foto_saldo_final) }}" alt="Saldo final">
            @endif
        </div>
    @endif
</body>
</html>