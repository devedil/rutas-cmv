<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitud de Viático - {{ $solicitud->codigo }}</title>
    <style>
        body { 
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; 
            font-size: 11px; 
            color: #1f2937; 
            margin: 0; 
            padding: 0; 
            line-height: 1.4;
        }

        /* Encabezado */
        .header { 
            text-align: center; 
            margin-bottom: 15px; 
            border-bottom: 2px solid #4f46e5; 
            padding-bottom: 8px; 
        }
        .header h1 { 
            font-size: 18px; 
            margin: 0; 
            color: #111827;
            text-transform: uppercase; 
            letter-spacing: 0.5px;
        }
        .subtitulo { 
            color: #6b7280; 
            margin-top: 4px; 
            font-size: 10px; 
        }

        /* Títulos de Sección */
        h2 { 
            font-size: 12px; 
            margin-top: 15px; 
            margin-bottom: 6px; 
            background: #f3f4f6; 
            padding: 5px 8px; 
            border-left: 3px solid #4f46e5;
            color: #374151;
            text-transform: uppercase;
        }

        /* Tablas */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 10px; 
        }
        th, td { 
            border: 1px solid #e5e7eb; 
            padding: 6px 8px; 
            text-align: left; 
            vertical-align: top; 
        }
        th { 
            background: #f9fafb; 
            font-weight: bold; 
            color: #4b5563;
        }

        /* Tabla de Baremos */
        .tabla-baremos th {
            background-color: #f3f4f6;
            font-size: 10px;
            text-transform: uppercase;
        }
        .monto-col {
            text-align: right;
            font-weight: bold;
            width: 25%;
        }

        /* Sub-desgloses (Comida y Vehículo) */
        .desglose-box {
            font-size: 10px;
            color: #4b5563;
            margin-top: 4px;
            border-left: 2px solid #d1d5db;
            padding-left: 6px;
        }
        .desglose-row {
            margin-bottom: 2px;
        }

        /* Badges & Alertas */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }
        .badge-success { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-warning { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-danger  { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        .sobrecargo-box {
            margin-top: 5px;
            padding: 4px 6px;
            background-color: #fffbe2;
            border: 1px solid #fcd34d;
            border-radius: 4px;
            color: #92400e;
            font-size: 9px;
            text-align: left;
        }

        /* Resumen Financiero */
        .totales-table th { text-align: right; background: #fff; }
        .totales-table td { font-weight: bold; text-align: right; width: 30%; }

        .vacio { color: #9ca3af; font-style: italic; }

        /* Contenedor de firmas */
        .firmas-container { 
            width: 100%; 
            margin-top: 50px; 
            text-align: center;
        }
        .firma-box { 
            display: inline-block; 
            width: 30%; 
            margin: 0 1%; 
        }
        .linea-firma { 
            border-top: 1px solid #374151; 
            margin-bottom: 4px; 
            width: 100%; 
        }
        .firma-texto { 
            font-size: 10px; 
            font-weight: bold; 
            color: #111827;
        }
    </style>
</head>
<body>

    <!-- Encabezado del Comprobante -->
    <div class="header">
        <h1>Solicitud de Viático</h1>
        <div class="subtitulo">
            Código: <strong>{{ $solicitud->codigo }}</strong> | 
            Estatus: <strong>{{ strtoupper($solicitud->estatus) }}</strong> | 
            Fecha Solicitud: {{ \Carbon\Carbon::parse($solicitud->fecha_solicitud ?? $solicitud->created_at)->format('d/m/Y') }}
        </div>
    </div>

    <!-- Sección 1: Información Operativa -->
    <h2>1. Información Operativa y de Ruta</h2>
    <table>
        <tr>
            <th style="width: 15%;">Chofer:</th>
            <td style="width: 35%;">
                <strong>{{ $solicitud->chofer->nombres ?? 'N/A' }} {{ $solicitud->chofer->apellidos ?? '' }}</strong>
                @if(isset($solicitud->chofer->documento_identidad))
                    <br><span style="font-size: 9px; color: #6b7280;">C.I: {{ $solicitud->chofer->documento_identidad }}</span>
                @endif
            </td>
            <th style="width: 15%;">Vehículo:</th>
            <td style="width: 35%;">
                <strong>Placa: {{ $solicitud->vehiculo->placa ?? 'N/A' }}</strong>
                @if(isset($solicitud->vehiculo->marca))
                    <br><span style="font-size: 9px; color: #6b7280;">{{ $solicitud->vehiculo->marca }} {{ $solicitud->vehiculo->modelo }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Ruta:</th>
            <td colspan="3">
                <strong>{{ $solicitud->ruta->nombre ?? 'Sin Ruta Especificada' }}</strong>
                @if(isset($solicitud->ruta->origen) && isset($solicitud->ruta->destino))
                    <span style="color: #6b7280;">({{ $solicitud->ruta->origen }} &rarr; {{ $solicitud->ruta->destino }})</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Fecha Salida:</th>
            <td>{{ \Carbon\Carbon::parse($solicitud->fecha_salida)->format('d/m/Y') }}</td>
            <th>Retorno Est.:</th>
            <td>
                {{ $solicitud->fecha_retorno_estimado ? \Carbon\Carbon::parse($solicitud->fecha_retorno_estimado)->format('d/m/Y') : 'N/A' }}
                <span style="color: #4f46e5; font-weight: bold;">({{ $solicitud->dias_viaje ?? 1 }} día(s))</span>
            </td>
        </tr>
    </table>

    <!-- Sección 2: Desglose de Baremos -->
    <h2>2. Desglose de Baremos Calculados</h2>
    <table class="tabla-baremos">
        <thead>
            <tr>
                <th style="width: 40%;">Concepto</th>
                <th style="width: 35%;">Base de Cálculo / Analítica</th>
                <th style="width: 25%; text-align: right;">Monto Estimado</th>
            </tr>
        </thead>
        <tbody>
            <!-- COMIDA -->
            @php
                $baremoComida = $solicitud->ruta->baremo_comida ?? $solicitud->ruta->baremoComida ?? null;
                $scComida = $solicitud->sobrecargos->firstWhere('tipo', 'comida');
                
                $desayuno = $baremoComida->monto_desayuno ?? 0;
                $almuerzo = $baremoComida->monto_almuerzo ?? 0;
                $cena = $baremoComida->monto_cena ?? 0;
                $subtotalDiaComida = $baremoComida->total_pagar ?? ($desayuno + $almuerzo + $cena);
                
                $diasViaje = $solicitud->dias_viaje ?? 1;
                $totalComidaBase = $subtotalDiaComida * $diasViaje;
                $totalComidaFinal = $totalComidaBase + ($scComida->monto ?? 0);
            @endphp
            <tr>
                <td>
                    <strong>Comida / Alimentación</strong>
                    <br><span style="font-size: 9px; color: #9ca3af;">Desglose del baremo diario</span>
                    <div class="desglose-box">
                        <div class="desglose-row">Desayuno: <strong>${{ number_format($desayuno, 2) }}</strong></div>
                        <div class="desglose-row">Almuerzo: <strong>${{ number_format($almuerzo, 2) }}</strong></div>
                        <div class="desglose-row">Cena: <strong>${{ number_format($cena, 2) }}</strong></div>
                        <div class="desglose-row" style="border-top: 1px solid #e5e7eb; padding-top: 2px; margin-top: 2px;">
                            Subtotal Día: <strong style="color: #4f46e5;">${{ number_format($subtotalDiaComida, 2) }}</strong>
                        </div>
                    </div>
                </td>
                <td>
                    Duración: <strong>{{ $diasViaje }} día(s)</strong>
                    <br><span style="font-size: 9px; color: #9ca3af;">Multiplicado por el subtotal diario</span>
                </td>
                <td class="monto-col">
                    <div>${{ number_format($totalComidaFinal, 2) }}</div>
                    @if($scComida)
                        <div class="sobrecargo-box">
                            <strong>+${{ number_format($scComida->monto, 2) }}</strong> (Sobrecargo)
                            <br><em>{{ $scComida->motivo ?? $scComida->descripcion ?? 'Sin motivo' }}</em>
                        </div>
                    @endif
                </td>
            </tr>

            <!-- COMBUSTIBLE -->
            @php
                $scCombust = $solicitud->sobrecargos->firstWhere('tipo', 'combustible');
                
                $capacidadTanque = $solicitud->vehiculo->capacidad_tanque ?? 0;
                $litrosDisponibles = $solicitud->litros_disponibles ?? 0;
                $rendimientoTeorico = $solicitud->vehiculo->promedio_consumo_cache ?? 0;
                $distanciaRuta = $solicitud->ruta->distancia_estimada_km ?? 0;
                
                $autonomiaKm = $litrosDisponibles * $rendimientoTeorico;
                $litrosNecesarios = $rendimientoTeorico > 0 ? ($distanciaRuta / $rendimientoTeorico) : 0;
                $litrosFaltantes = max(0, $litrosNecesarios - $litrosDisponibles);
                $necesitaRecarga = $distanciaRuta > $autonomiaKm;

                // Monto base calculado para combustible
                $montoCombustibleBase = $solicitud->monto_combustible ?? 0; 
                $totalCombustibleFinal = $montoCombustibleBase + ($scCombust->monto ?? 0);
            @endphp
            <tr>
                <td>
                    <strong>Combustible</strong>
                    <div class="desglose-box">
                        <div class="desglose-row">Capacidad tanque: <strong>{{ $capacidadTanque }} L</strong></div>
                        <div class="desglose-row">Litros disponibles: <strong style="color: #2563eb;">{{ $litrosDisponibles }} L</strong></div>
                        <div class="desglose-row">Rendimiento: <strong>{{ $rendimientoTeorico }} Km/L</strong></div>
                    </div>
                </td>
                <td>
                    Distancia ruta: <strong>{{ number_format($distanciaRuta, 2) }} Km</strong><br>
                    Autonomía actual: <strong style="color: #4f46e5;">{{ number_format($autonomiaKm, 2) }} Km</strong>
                    <div style="margin-top: 4px;">
                        @if($necesitaRecarga)
                            <span class="badge badge-danger">⚠️ Requiere recargar (~{{ number_format($litrosFaltantes, 2) }} L faltantes)</span>
                        @else
                            <span class="badge badge-success">✅ Autonomía suficiente</span>
                        @endif
                    </div>
                </td>
                <td class="monto-col">
                    <div>${{ number_format($totalCombustibleFinal, 2) }}</div>
                    @if($scCombust)
                        <div class="sobrecargo-box">
                            <strong>+${{ number_format($scCombust->monto, 2) }}</strong> (Sobrecargo)
                            <br><em>{{ $scCombust->motivo ?? $scCombust->descripcion ?? 'Sin motivo' }}</em>
                        </div>
                    @endif
                </td>
            </tr>

            <!-- PEAJES -->
            @php
                $scPeaje = $solicitud->sobrecargos->firstWhere('tipo', 'peaje');
                $baremoPeaje = collect($solicitud->ruta->baremo_peaje ?? $solicitud->ruta->baremoPeaje ?? [])->first();
                
                $numPeajes = $baremoPeaje->numero_peajes ?? $baremoPeaje['numero_peajes'] ?? 0;
                $costoPeaje = $baremoPeaje->costo_peaje ?? $baremoPeaje['costo_peaje'] ?? 0;
                
                $montoPeajeBase = $numPeajes * $costoPeaje;
                $totalPeajeFinal = $montoPeajeBase + ($scPeaje->monto ?? 0);
            @endphp
            <tr>
                <td>
                    <strong>Peajes</strong>
                    <br><span style="font-size: 9px; color: #9ca3af;">Puntos de cobro en ruta</span>
                </td>
                <td>
                    Cantidad: <strong>{{ $numPeajes }} peaje(s)</strong>
                    @if($costoPeaje > 0)
                        <br><span style="font-size: 9px; color: #6b7280;">Tarifa: ${{ number_format($costoPeaje, 2) }} c/u</span>
                    @endif
                </td>
                <td class="monto-col">
                    <div>${{ number_format($totalPeajeFinal, 2) }}</div>
                    @if($scPeaje)
                        <div class="sobrecargo-box">
                            <strong>+${{ number_format($scPeaje->monto, 2) }}</strong> (Sobrecargo)
                            <br><em>{{ $scPeaje->motivo ?? $scPeaje->descripcion ?? 'Sin motivo' }}</em>
                        </div>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Sección 3: Resumen Financiero y Decisión de Recarga -->
    <h2>3. Balance Financiero</h2>
    <table>
        <tr>
            <!-- Decisión de Recarga -->
            <td style="width: 50%; vertical-align: middle;">
                @if(($solicitud->monto_a_depositar ?? 0) > 0)
                    <div class="badge badge-warning" style="display: block; padding: 8px; font-size: 10px;">
                        <strong>⚠️ SE REQUIERE RECARGA DE TARJETA</strong>
                        <p style="margin: 4px 0 0 0; font-weight: normal; font-size: 9px; color: #78350f;">
                            El saldo disponible en la tarjeta no cubre el total de viáticos calculados. Debe depositarse la diferencia antes de la salida.
                        </p>
                    </div>
                @else
                    <div class="badge badge-success" style="display: block; padding: 8px; font-size: 10px;">
                        <strong>✅ TARJETA CON SALDO SUFICIENTE</strong>
                        <p style="margin: 4px 0 0 0; font-weight: normal; font-size: 9px; color: #064e3b;">
                            El saldo actual en la tarjeta cubre completamente el presupuesto total de la ruta. No se requiere depósito adicional.
                        </p>
                    </div>
                @endif
            </td>
            
            <!-- Resumen Matemático -->
            <td style="width: 50%; padding: 0;">
                <table class="totales-table" style="margin-bottom: 0; border: none;">
                    <tr>
                        <th style="border: none; border-bottom: 1px solid #e5e7eb;">Total Viáticos Calculados:</th>
                        <td style="border: none; border-bottom: 1px solid #e5e7eb;">
                            ${{ number_format($solicitud->monto_total_precargado ?? 0, 2) }}
                        </td>
                    </tr>
                    <tr>
                        <th style="border: none; border-bottom: 1px solid #e5e7eb; color: #2563eb;">Saldo Disponible en Tarjeta:</th>
                        <td style="border: none; border-bottom: 1px solid #e5e7eb; color: #2563eb;">
                            - ${{ number_format($solicitud->saldo_tarjeta ?? 0, 2) }}
                        </td>
                    </tr>
                    <tr>
                        <th style="border: none; font-size: 11px; background-color: #f9fafb;">MONTO A DEPOSITAR:</th>
                        <td style="border: none; font-size: 13px; color: #4f46e5; background-color: #f9fafb;">
                            ${{ number_format($solicitud->monto_a_depositar ?? 0, 2) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Observaciones (Si existen) -->
    @if(!empty($solicitud->observaciones))
        <h2>4. Observaciones</h2>
        <div style="padding: 6px 8px; border: 1px solid #e5e7eb; font-size: 10px; color: #4b5563;">
            {{ $solicitud->observaciones }}
        </div>
    @endif

    <!-- SECCIÓN DE FIRMAS -->
    <div class="firmas-container">
        <div class="firma-box">
            <div class="linea-firma"></div>
            <div class="firma-texto">Preparado por</div>
            <div style="font-size: 9px; color: #6b7280;">Departamento de Tráfico</div>
        </div>

        <div class="firma-box">
            <div class="linea-firma"></div>
            <div class="firma-texto">Revisado / Aprobado por</div>
            <div style="font-size: 9px; color: #6b7280;">Gerencia</div>
        </div>

        <div class="firma-box">
            <div class="linea-firma"></div>
            <div class="firma-texto">Recibido Conforme</div>
            <div style="font-size: 9px; color: #6b7280;">
                Chofer: {{ $solicitud->chofer->nombres ?? '_________________' }}
            </div>
        </div>
    </div>

</body>
</html>