<?php

namespace App\Http\Controllers;

use App\Models\BaremoComida;
use App\Models\BaremoCombustible;
use App\Models\BaremoPeaje;
use App\Models\Ruta;
use App\Models\Vehiculo;
use App\Services\TasaCambioService;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\SolicitudViatico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\BaremoSobrecargo;
use App\Models\RelacionViatico;

class SolicitudViaticoController extends Controller
{


    public function __construct(private TasaCambioService $tasaCambioService) {}

    public function index(Request $request)
    {
        $query = SolicitudViatico::with(['chofer', 'vehiculo', 'ruta']);

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        if ($request->filled('chofer_id')) {
            $query->where('chofer_id', $request->chofer_id);
        }

        return response()->json($query->latest('fecha_solicitud')->paginate(20));
    }






    public function calcularViaticos(Request $request)
    {
        $validated = $request->validate([
            'ruta_id' => ['required', 'exists:rutas,id'],
            'vehiculo_id' => ['required', 'exists:vehiculos,id'],
            'litros_disponibles' => ['required', 'numeric', 'min:0'],
            'detalle_comidas' => ['nullable', 'array'],
            'detalle_comidas.*.dia' => ['required_with:detalle_comidas', 'integer', 'min:1'],
            'detalle_comidas.*.fecha' => ['nullable', 'date'],
            'detalle_comidas.*.desayuno' => ['required_with:detalle_comidas', 'boolean'],
            'detalle_comidas.*.almuerzo' => ['required_with:detalle_comidas', 'boolean'],
            'detalle_comidas.*.cena' => ['required_with:detalle_comidas', 'boolean'],
            'saldo_tarjeta' => ['required', 'numeric', 'min:0'],
        ]);

        $detalleComidas = $validated['detalle_comidas'] ?? [];

        $montos = $this->calcularMontosBaremos(
            $validated['vehiculo_id'],
            $validated['ruta_id'],
            (float) $validated['litros_disponibles'],
            $detalleComidas
        );

        $montoADepositar = max(0, $montos['total'] - $validated['saldo_tarjeta']);

        $tasaInfo = $this->tasaCambioService->obtenerTasaDelDia();

        return response()->json([
            'calculos' => [
                'monto_peaje' => $montos['peaje'],
                'monto_comida' => $montos['comida_total'],
                'monto_combustible' => $montos['combustible'],
                'litros_faltantes' => $montos['litros_faltantes'],
                'total_viaticos' => $montos['total'],
                'saldo_tarjeta' => (float) $validated['saldo_tarjeta'],
                'monto_a_depositar' => $montoADepositar,
                // Equivalentes en bolívares a la tasa vigente
                'tasa_cambio' => $tasaInfo['tasa'],
                'tasa_actualizada' => $tasaInfo['actualizada'],
                'fecha_tasa' => $tasaInfo['fecha_tasa'],
                'monto_peaje_bs' => round($montos['peaje'] * $tasaInfo['tasa'], 2),
                'monto_comida_bs' => round($montos['comida_total'] * $tasaInfo['tasa'], 2),
                'monto_combustible_bs' => round($montos['combustible'] * $tasaInfo['tasa'], 2),
                'total_viaticos_bs' => round($montos['total'] * $tasaInfo['tasa'], 2),
                'monto_a_depositar_bs' => round($montoADepositar * $tasaInfo['tasa'], 2),
            ],
        ]);
    }


   public function store(Request $request)
    {
        $validated = $request->validate([
            'chofer_id' => ['required', 'exists:choferes,id'],
            'vehiculo_id' => ['required', 'exists:vehiculos,id'],
            'ruta_id' => ['required', 'exists:rutas,id'],
            'fecha_salida' => ['required', 'date'],
            'fecha_retorno_estimado' => ['nullable', 'date', 'after_or_equal:fecha_salida'],
            'dias_viaje' => ['required', 'integer', 'min:1'],
            'saldo_tarjeta' => ['required', 'numeric', 'min:0'],
            'litros_disponibles' => ['required', 'numeric', 'min:0'],
            'numero_tarjeta' => ['required', 'string', 'max:50'],
            'detalle_comidas' => ['nullable', 'array'],
            'detalle_comidas.*.dia' => ['required_with:detalle_comidas', 'integer', 'min:1'],
            'detalle_comidas.*.fecha' => ['nullable', 'date'],
            'detalle_comidas.*.desayuno' => ['required_with:detalle_comidas', 'boolean'],
            'detalle_comidas.*.almuerzo' => ['required_with:detalle_comidas', 'boolean'],
            'detalle_comidas.*.cena' => ['required_with:detalle_comidas', 'boolean'],
        ]);

        $solicitud = DB::transaction(function () use ($validated) {
            $detalleComidas = $validated['detalle_comidas'] ?? [];

            $montos = $this->calcularMontosBaremos(
                $validated['vehiculo_id'],
                $validated['ruta_id'],
                (float) $validated['litros_disponibles'],
                $detalleComidas
            );

            $montoADepositar = max(0, $montos['total'] - $validated['saldo_tarjeta']);
            $codigo = $this->generarCodigo();

            // Se congela la tasa vigente el día de la solicitud (hoy).
            $tasaInfo = $this->tasaCambioService->obtenerTasaDelDia();
            $tasa = $tasaInfo['tasa'];

            $solicitud = SolicitudViatico::create([
                'codigo' => $codigo,
                'chofer_id' => $validated['chofer_id'],
                'vehiculo_id' => $validated['vehiculo_id'],
                'ruta_id' => $validated['ruta_id'],
                'fecha_solicitud' => now()->toDateString(),
                'fecha_salida' => $validated['fecha_salida'],
                'fecha_retorno_estimado' => $validated['fecha_retorno_estimado'] ?? null,
                'dias_viaje' => $validated['dias_viaje'],
                'litros_disponibles' => $validated['litros_disponibles'],
                'saldo_tarjeta' => $validated['saldo_tarjeta'],
                'numero_tarjeta' => $validated['numero_tarjeta'],
                'detalle_comidas' => $detalleComidas,
                'recargos_tarjeta' => 0,
                'monto_peaje_precargado' => $montos['peaje'],
                'monto_comida_precargado' => $montos['comida_total'],
                'monto_combustible_precargado' => $montos['combustible'],
                'monto_total_precargado' => $montos['total'],
                'monto_a_depositar' => $montoADepositar,
                'tasa_cambio_solicitud' => $tasa,
                'monto_peaje_precargado_bs' => round($montos['peaje'] * $tasa, 2),
                'monto_comida_precargado_bs' => round($montos['comida_total'] * $tasa, 2),
                'monto_combustible_precargado_bs' => round($montos['combustible'] * $tasa, 2),
                'monto_total_precargado_bs' => round($montos['total'] * $tasa, 2),
                'estatus' => 'pendiente',
            ]);

            \App\Models\RelacionViatico::create([
                'solicitud_viatico_id' => $solicitud->id,
                'estatus' => 'en_progreso',
                'total_gastado' => 0,
                'saldo_restante' => $solicitud->saldo_tarjeta + $solicitud->recargos_tarjeta,
            ]);

            return $solicitud;
        });

        return response()->json($solicitud->load(['chofer', 'vehiculo', 'ruta']), 201);
    }

    
    public function show($id)
    {
        // Ya no se cargan relaciones de baremo desde la ruta (ruta.baremoComida / ruta.baremoPeaje);
        // los montos ya están precargados en la propia solicitud.
        $solicitud = SolicitudViatico::with([
            'chofer',
            'vehiculo',
            'ruta',
            'relacionViatico',
            'sobrecargos.creadoPor',
        ])->findOrFail($id);

        return response()->json($solicitud);
    }

    public function update(Request $request, SolicitudViatico $solicitudViatico)
    {
        $validated = $request->validate([
            'fecha_salida' => ['sometimes', 'date'],
            'fecha_retorno_estimado' => ['nullable', 'date'],
            'saldo_tarjeta' => ['sometimes', 'numeric', 'min:0'],
            'numero_tarjeta' => ['sometimes', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $solicitudViatico->update($validated);

        if ($solicitudViatico->relacionViatico) {
            $relacion = $solicitudViatico->relacionViatico;
            $dineroDisponible = $solicitudViatico->saldo_tarjeta + $solicitudViatico->recargos_tarjeta;
            $relacion->update([
                'saldo_restante' => $dineroDisponible - $relacion->total_gastado,
            ]);
        }

        return response()->json($solicitudViatico);
    }

    /**
     * Sube o reemplaza la foto del comprobante de recarga/estado de la tarjeta.
     */
    public function subirComprobanteTarjeta(Request $request, SolicitudViatico $solicitudViatico)
    {
        $validated = $request->validate([
            'comprobante' => ['required', 'image', 'max:5120'], // 5MB máx
        ]);

        // Si ya existía un comprobante previo, lo eliminamos para no dejar basura en storage
        if ($solicitudViatico->foto_comprobante) {
            Storage::disk('public')->delete($solicitudViatico->foto_comprobante);
        }

        $ruta = $request->file('comprobante')->store('comprobantes-viaticos', 'public');

        $solicitudViatico->update(['foto_comprobante' => $ruta]);

        return response()->json(
            $solicitudViatico->fresh(['chofer', 'vehiculo', 'ruta', 'relacionViatico', 'sobrecargos.creadoPor'])
        );
    }

    public function agregarRecargo(Request $request, SolicitudViatico $solicitudViatico)
    {
        $validated = $request->validate([
            'monto' => ['required', 'numeric', 'gt:0'],
        ]);

        $solicitudViatico->increment('recargos_tarjeta', $validated['monto']);

        if ($solicitudViatico->relacionViatico) {
            $relacion = $solicitudViatico->relacionViatico;
            $dineroDisponible = $solicitudViatico->saldo_tarjeta + $solicitudViatico->recargos_tarjeta;
            $relacion->update([
                'saldo_restante' => $dineroDisponible - $relacion->total_gastado,
            ]);
        }

        return response()->json($solicitudViatico->fresh(['chofer', 'vehiculo', 'ruta', 'relacionViatico']));
    }

    public function aprobar(Request $request, SolicitudViatico $solicitudViatico)
    {
        $request->validate([
            'estatus' => ['required', 'in:aprobada,rechazada'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $solicitudViatico->update([
            'estatus' => $request->estatus,
            'aprobado_por' => $request->user()->id,
            'aprobado_at' => now(),
            'observaciones' => $request->observaciones,
        ]);

        return response()->json($solicitudViatico->load('aprobadoPor'));
    }

    public function destroy(SolicitudViatico $solicitudViatico)
    {
        if ($solicitudViatico->foto_comprobante) {
            Storage::disk('public')->delete($solicitudViatico->foto_comprobante);
        }

        $solicitudViatico->delete();
        return response()->json(null, 204);
    }

    /**
     * Calcula los montos de peaje, comida y combustible usando los baremos
     * activos vigentes (catálogos globales / por vehículo), la cantidad de
     * peajes de la ruta, y el detalle de comidas por día.
     * Único punto de verdad usado tanto en la previsualización (calcularViaticos)
     * como al momento de guardar la solicitud (store).
     */
  private function calcularMontosBaremos(int $vehiculoId, int $rutaId, float $litrosDisponibles, array $detalleComidas = []): array
    {
        // SIN CAMBIOS — sigue trabajando 100% en USD, que es la moneda base de los baremos
        $ruta = Ruta::findOrFail($rutaId);
        $vehiculo = Vehiculo::findOrFail($vehiculoId);

        $baremoPeaje = BaremoPeaje::query()->where('activo', true)->where('vehiculo_id', $vehiculoId)->first();
        $montoPeaje = ($baremoPeaje->costo_peaje ?? 0) * ($ruta->numero_peajes ?? 0);

        $baremoComida = BaremoComida::query()->where('activo', true)->first();
        $montoComidaTotal = 0;
        foreach ($detalleComidas as $dia) {
            if (!empty($dia['desayuno'])) $montoComidaTotal += $baremoComida->monto_desayuno ?? 0;
            if (!empty($dia['almuerzo'])) $montoComidaTotal += $baremoComida->monto_almuerzo ?? 0;
            if (!empty($dia['cena'])) $montoComidaTotal += $baremoComida->monto_cena ?? 0;
        }

        $baremoCombustible = BaremoCombustible::query()->where('activo', true)->first();
        $rendimiento = (float) ($vehiculo->promedio_consumo_cache ?? 0);
        $distanciaRuta = (float) ($ruta->distancia_estimada_km ?? 0);
        $litrosNecesarios = $rendimiento > 0 ? ($distanciaRuta / $rendimiento) : 0;
        $litrosFaltantes = max(0, $litrosNecesarios - $litrosDisponibles);
        $montoCombustible = $litrosFaltantes * ($baremoCombustible->precio_litro ?? 0);

        return [
            'peaje' => round($montoPeaje, 2),
            'comida_total' => round($montoComidaTotal, 2),
            'combustible' => round($montoCombustible, 2),
            'litros_faltantes' => round($litrosFaltantes, 2),
            'total' => round($montoPeaje + $montoComidaTotal + $montoCombustible, 2),
        ];
    }



    private function generarCodigo(): string
    {
        $anio = now()->year;

        $ultimo = SolicitudViatico::query()->where('codigo', 'like', "REQ-{$anio}-%")
            ->orderByDesc('id')
            ->value('codigo');

        $siguiente = 1;

        if ($ultimo) {
            $partes = explode('-', $ultimo);
            $siguiente = (int) end($partes) + 1;
        }

        return sprintf('REQ-%d-%03d', $anio, $siguiente);
    }

    public function agregarSobrecargo(Request $request, SolicitudViatico $solicitudViatico)
    {
        $validated = $request->validate([
            'tipo_baremo' => ['required', 'in:peaje,comida,combustible'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'motivo' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request, $solicitudViatico) {
            BaremoSobrecargo::updateOrCreate(
                [
                    'solicitud_viatico_id' => $solicitudViatico->id,
                    'tipo_baremo' => $validated['tipo_baremo'],
                ],
                [
                    'monto' => $validated['monto'],
                    'motivo' => $validated['motivo'],
                    'creado_por' => $request->user()->id,
                ]
            );

            $this->recalcularTotalesConSobrecargos($solicitudViatico);
        });

        return response()->json(
            $solicitudViatico->fresh(['chofer', 'vehiculo', 'ruta', 'relacionViatico', 'sobrecargos.creadoPor'])
        );
    }

    public function eliminarSobrecargo(SolicitudViatico $solicitudViatico, BaremoSobrecargo $sobrecargo)
    {
        abort_unless($sobrecargo->solicitud_viatico_id === $solicitudViatico->id, 404);

        DB::transaction(function () use ($sobrecargo, $solicitudViatico) {
            $sobrecargo->delete();
            $this->recalcularTotalesConSobrecargos($solicitudViatico);
        });

        return response()->json(
            $solicitudViatico->fresh(['chofer', 'vehiculo', 'ruta', 'relacionViatico', 'sobrecargos.creadoPor'])
        );
    }

    private function recalcularTotalesConSobrecargos(SolicitudViatico $solicitudViatico): void
    {
        $totalSobrecargos = $solicitudViatico->sobrecargos()->sum('monto');

        $total = $solicitudViatico->monto_peaje_precargado
            + $solicitudViatico->monto_comida_precargado
            + $solicitudViatico->monto_combustible_precargado
            + $totalSobrecargos;

        $montoADepositar = max(0, $total - $solicitudViatico->saldo_tarjeta);

        // Recalculamos también el equivalente en Bs usando la tasa YA congelada de la solicitud
        // (no se vuelve a consultar la tasa del día actual, se respeta la del momento de creación).
        $tasa = (float) ($solicitudViatico->tasa_cambio_solicitud ?? 0);

        $solicitudViatico->update([
            'monto_total_precargado' => $total,
            'monto_a_depositar' => $montoADepositar,
            'monto_total_precargado_bs' => round($total * $tasa, 2),
        ]);
    }


    public function descargarPdf(SolicitudViatico $solicitudViatico)
    {
        $solicitudViatico->load(['chofer', 'vehiculo', 'ruta', 'sobrecargos']);

        $pdf = Pdf::loadView('reportes.solicitud-viatico', ['solicitud' => $solicitudViatico])
            ->setPaper('letter', 'portrait');

        return $pdf->download("solicitud-viaticos-{$solicitudViatico->codigo}.pdf");
    }
}