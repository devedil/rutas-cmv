<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #1a1a1a; }
        h1 { font-size: 18px; margin-bottom: 2px; }
        h2 { font-size: 13px; margin-top: 20px; margin-bottom: 6px; border-bottom: 1px solid #ccc; padding-bottom: 4px; }
        .subtitulo { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ddd; padding: 5px 8px; text-align: left; }
        th { background: #f3f4f6; }
        .vacio { color: #999; font-style: italic; }
    </style>
</head>
<body>
    <h1>{{ $ruta->nombre }}</h1>
    <p class="subtitulo">{{ $ruta->origen }} &rarr; {{ $ruta->destino }} · Generado el {{ now()->format('d/m/Y H:i') }}</p>

    <h2>Solicitudes de Viáticos</h2>
    @if ($ruta->solicitudesViaticos->isEmpty())
        <p class="vacio">Sin solicitudes registradas para esta ruta.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Chofer</th>
                    <th>Vehículo</th>
                    <th>Fecha salida</th>
                    <th>Monto total</th>
                    <th>Estatus</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ruta->solicitudesViaticos as $s)
                <tr>
                    <td>{{ $s->codigo }}</td>
                    <td>{{ $s->chofer->nombres }} {{ $s->chofer->apellidos }}</td>
                    <td>{{ $s->vehiculo->placa }}</td>
                    <td>{{ \Carbon\Carbon::parse($s->fecha_salida)->format('d/m/Y') }}</td>
                    <td>{{ number_format($s->monto_total_precargado, 2) }}</td>
                    <td>{{ $s->estatus }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Control de Viajes (Combustible)</h2>
    @if ($ruta->controlViajes->isEmpty())
        <p class="vacio">Sin viajes registrados para esta ruta.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Vehículo</th>
                    <th>Chofer</th>
                    <th>Fecha inicio</th>
                    <th>KM recorrido</th>
                    <th>Lts consumidos</th>
                    <th>Promedio</th>
                    <th>Estatus</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ruta->controlViajes as $v)
                <tr>
                    <td>{{ $v->vehiculo->placa }}</td>
                    <td>{{ $v->chofer->nombres }} {{ $v->chofer->apellidos }}</td>
                    <td>{{ \Carbon\Carbon::parse($v->fecha_inicio)->format('d/m/Y') }}</td>
                    <td>{{ $v->km_recorrido ?? '—' }}</td>
                    <td>{{ $v->lts_consumidos ?? '—' }}</td>
                    <td>{{ $v->promedio_consumo ? $v->promedio_consumo . ' km/L' : '—' }}</td>
                    <td>{{ $v->estatus }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Baremos de Peaje</h2>
    @if ($ruta->baremoPeaje->isEmpty())
        <p class="vacio">Sin baremos de peaje configurados para esta ruta.</p>
    @else
        <table>
            <thead><tr><th>Nombre</th><th>Tipo vehículo</th><th>Monto</th></tr></thead>
            <tbody>
                @foreach ($ruta->baremoPeaje as $b)
                <tr>
                    <td>{{ $b->nombre }}</td>
                    <td>{{ $b->tipo_vehiculo ?? '—' }}</td>
                    <td>{{ number_format($b->monto, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Baremos de Combustible</h2>
    @if ($ruta->baremoCombustible->isEmpty())
        <p class="vacio">Sin baremos de combustible configurados para esta ruta.</p>
    @else
        <table>
            <thead><tr><th>Nombre</th><th>Monto base</th></tr></thead>
            <tbody>
                @foreach ($ruta->baremoCombustible as $b)
                <tr>
                    <td>{{ $b->nombre }}</td>
                    <td>{{ number_format($b->monto_base, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>