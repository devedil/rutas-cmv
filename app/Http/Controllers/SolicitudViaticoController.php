<?php

namespace App\Http\Controllers;

use App\Models\BaremoComida;
use App\Models\BaremoCombustible;
use App\Models\BaremoPeaje;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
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
            'saldo_tarjeta_bs' => ['required', 'numeric', 'min:0'],
            'ajuste_tasa_manual' => ['nullable', 'numeric', 'min:0'],
            'monto_caletero' => ['nullable', 'numeric', 'min:0'],
            'monto_otros' => ['nullable', 'numeric', 'min:0'],
        ]);

        $detalleComidas = $validated['detalle_comidas'] ?? [];
        $ajuste = (float) ($validated['ajuste_tasa_manual'] ?? 0);
        $montoCaletero = (float) ($validated['monto_caletero'] ?? 0);
        $montoOtros = (float) ($validated['monto_otros'] ?? 0);

        $montos = $this->calcularMontosBaremos(
            $validated['vehiculo_id'],
            $validated['ruta_id'],
            (float) $validated['litros_disponibles'],
            $detalleComidas
        );

        $tasaInfo = $this->tasaCambioService->obtenerTasaDelDia();
        $tasaOficial = $tasaInfo['tasa'];
        $tasaFinal = $tasaOficial + $ajuste;

        $totalConLibres = $montos['total'] + $montoCaletero + $montoOtros;

        $saldoTarjetaUsd = $tasaFinal > 0 ? round($validated['saldo_tarjeta_bs'] / $tasaFinal, 2) : 0;
        $montoADepositar = max(0, $totalConLibres - $saldoTarjetaUsd);

        return response()->json([
            'calculos' => [
                'monto_peaje' => $montos['peaje'],
                'monto_comida' => $montos['comida_total'],
                'monto_combustible' => $montos['combustible'],
                'monto_caletero' => round($montoCaletero, 2),
                'monto_otros' => round($montoOtros, 2),
                'litros_faltantes' => $montos['litros_faltantes'],
                'total_viaticos' => round($totalConLibres, 2),
                'saldo_tarjeta_bs' => (float) $validated['saldo_tarjeta_bs'],
                'saldo_tarjeta_usd' => $saldoTarjetaUsd,
                'monto_a_depositar' => $montoADepositar,
                'tasa_oficial' => $tasaOficial,
                'ajuste_tasa_manual' => $ajuste,
                'tasa_cambio' => $tasaFinal,
                'tasa_actualizada' => $tasaInfo['actualizada'],
                'fecha_tasa' => $tasaInfo['fecha_tasa'],
                'monto_peaje_bs' => round($montos['peaje'] * $tasaFinal, 2),
                'monto_comida_bs' => round($montos['comida_total'] * $tasaFinal, 2),
                'monto_combustible_bs' => round($montos['combustible'] * $tasaFinal, 2),
                'monto_caletero_bs' => round($montoCaletero * $tasaFinal, 2),
                'monto_otros_bs' => round($montoOtros * $tasaFinal, 2),
                'total_viaticos_bs' => round($totalConLibres * $tasaFinal, 2),
                'monto_a_depositar_bs' => round($montoADepositar * $tasaFinal, 2),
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
                'saldo_tarjeta_bs' => ['required', 'numeric', 'min:0'],
                'litros_disponibles' => ['required', 'numeric', 'min:0'],
                'numero_tarjeta' => ['required', 'string', 'max:50'],
                'numero_expediente' => ['nullable', 'string', 'max:100'],
                'ajuste_tasa_manual' => ['nullable', 'numeric', 'min:0'],
                'monto_caletero' => ['nullable', 'numeric', 'min:0'],
                'monto_otros' => ['nullable', 'numeric', 'min:0'],
                'detalle_comidas' => ['nullable', 'array'],
                'detalle_comidas.*.dia' => ['required_with:detalle_comidas', 'integer', 'min:1'],
                'detalle_comidas.*.fecha' => ['nullable', 'date'],
                'detalle_comidas.*.desayuno' => ['required_with:detalle_comidas', 'boolean'],
                'detalle_comidas.*.almuerzo' => ['required_with:detalle_comidas', 'boolean'],
                'detalle_comidas.*.cena' => ['required_with:detalle_comidas', 'boolean'],
            ]);

            $solicitud = DB::transaction(function () use ($validated) {
                $detalleComidas = $validated['detalle_comidas'] ?? [];
                $ajuste = (float) ($validated['ajuste_tasa_manual'] ?? 0);
                $montoCaletero = (float) ($validated['monto_caletero'] ?? 0);
                $montoOtros = (float) ($validated['monto_otros'] ?? 0);

                $montos = $this->calcularMontosBaremos(
                    $validated['vehiculo_id'],
                    $validated['ruta_id'],
                    (float) $validated['litros_disponibles'],
                    $detalleComidas
                );

                $codigo = $this->generarCodigo();
                $tasaInfo = $this->tasaCambioService->obtenerTasaDelDia();
                $tasaOficial = $tasaInfo['tasa'];
                $tasaFinal = $tasaOficial + $ajuste;

                $totalConLibres = round($montos['total'] + $montoCaletero + $montoOtros, 2);

                $saldoTarjetaUsd = $tasaFinal > 0 ? round($validated['saldo_tarjeta_bs'] / $tasaFinal, 2) : 0;
                $montoADepositar = max(0, $totalConLibres - $saldoTarjetaUsd);

                $recargoUsd = $montoADepositar;
                $recargoBs = round($recargoUsd * $tasaFinal, 2);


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
                    'saldo_tarjeta_bs' => $validated['saldo_tarjeta_bs'],
                    'saldo_tarjeta_usd' => $saldoTarjetaUsd,
                    'recargos_tarjeta_bs' => $recargoBs,   // ANTES: 0
                    'recargos_tarjeta_usd' => $recargoUsd, // ANTES: 0
                    'numero_tarjeta' => $validated['numero_tarjeta'],
                    'numero_expediente' => $validated['numero_expediente'] ?? null,
                    'detalle_comidas' => $detalleComidas,
                    'monto_peaje_precargado' => $montos['peaje'],
                    'monto_comida_precargado' => $montos['comida_total'],
                    'monto_combustible_precargado' => $montos['combustible'],
                    'monto_caletero_precargado' => $montoCaletero,
                    'monto_otros_precargado' => $montoOtros,
                    'monto_total_precargado' => $totalConLibres,
                    'monto_a_depositar' => $montoADepositar,
                    'tasa_oficial_dia' => $tasaOficial,
                    'ajuste_tasa_manual' => $ajuste,
                    'tasa_cambio_solicitud' => $tasaFinal,
                    'monto_peaje_precargado_bs' => round($montos['peaje'] * $tasaFinal, 2),
                    'monto_comida_precargado_bs' => round($montos['comida_total'] * $tasaFinal, 2),
                    'monto_combustible_precargado_bs' => round($montos['combustible'] * $tasaFinal, 2),
                    'monto_caletero_precargado_bs' => round($montoCaletero * $tasaFinal, 2),
                    'monto_otros_precargado_bs' => round($montoOtros * $tasaFinal, 2),
                    'monto_total_precargado_bs' => round($totalConLibres * $tasaFinal, 2),
                    'estatus' => 'pendiente',
                ]);

                \App\Models\RelacionViatico::create([
                    'solicitud_viatico_id' => $solicitud->id,
                    'estatus' => 'en_progreso',
                    'total_gastado' => 0,
                    // El dinero disponible desde el día 1 es saldo inicial + la recarga dictada
                    'saldo_restante' => $saldoTarjetaUsd + $recargoUsd,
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
            'saldo_tarjeta_bs' => ['sometimes', 'numeric', 'min:0'],
            'numero_tarjeta' => ['sometimes', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string'],
        ]);

        if (isset($validated['saldo_tarjeta_bs'])) {
            $tasa = (float) ($solicitudViatico->tasa_cambio_solicitud ?? 0);
            $validated['saldo_tarjeta_usd'] = $tasa > 0 ? round($validated['saldo_tarjeta_bs'] / $tasa, 2) : 0;
        }

        $solicitudViatico->update($validated);

        if ($solicitudViatico->relacionViatico) {
            $relacion = $solicitudViatico->relacionViatico;
            $dineroDisponibleUsd = $solicitudViatico->saldo_tarjeta_usd + $solicitudViatico->recargos_tarjeta_usd;
            $relacion->update([
                'saldo_restante' => $dineroDisponibleUsd - $relacion->total_gastado,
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
        'tipo_baremo' => ['required', 'in:peaje,comida,combustible,caletero,otros'],
        'monto' => ['required', 'numeric', 'gt:0'],
        'motivo' => ['required', 'string', 'max:500'],
    ]);

        $tasa = (float) ($solicitudViatico->tasa_cambio_solicitud ?? 0);
        $montoUsd = $tasa > 0 ? round($validated['monto_bs'] / $tasa, 2) : 0;

        $solicitudViatico->increment('recargos_tarjeta_bs', $validated['monto_bs']);
        $solicitudViatico->increment('recargos_tarjeta_usd', $montoUsd);

        if ($solicitudViatico->relacionViatico) {
            $relacion = $solicitudViatico->relacionViatico;
            $dineroDisponibleUsd = $solicitudViatico->saldo_tarjeta_usd + $solicitudViatico->recargos_tarjeta_usd;
            $relacion->update([
                'saldo_restante' => $dineroDisponibleUsd - $relacion->total_gastado,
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
            + $solicitudViatico->monto_caletero_precargado
            + $solicitudViatico->monto_otros_precargado
            + $totalSobrecargos;

        $montoADepositar = max(0, $total - $solicitudViatico->saldo_tarjeta_usd);
        $tasa = (float) ($solicitudViatico->tasa_cambio_solicitud ?? 0);

        $solicitudViatico->update([
            'monto_total_precargado' => $total,
            'monto_a_depositar' => $montoADepositar,
            'monto_total_precargado_bs' => round($total * $tasa, 2),
            'recargos_tarjeta_bs' => round($montoADepositar * $tasa, 2),
            'recargos_tarjeta_usd' => $montoADepositar,
        ]);

        // La rendición depende de saldo + recarga; hay que sincronizarla también
        if ($solicitudViatico->relacionViatico) {
            $relacion = $solicitudViatico->relacionViatico;
            $dineroDisponible = $solicitudViatico->saldo_tarjeta_usd + $solicitudViatico->recargos_tarjeta_usd;
            $relacion->update([
                'saldo_restante' => $dineroDisponible - $relacion->total_gastado,
            ]);
        }
    }

// ===================== MÉTODOS AUXILIARES (agregar a la clase) =====================

/**
 * Formatea un número con separador de miles (punto) y decimales (coma).
 * Si $decimales es null, se conserva el número tal cual (para enteros).
 */
private function formatearMonto($valor, int $decimales = 2): string
{
    if ($valor === null) return '—';
    return number_format((float) $valor, $decimales, ',', '.');
}

/**
 * Convierte un texto a mayúsculas si es string; si es número lo devuelve igual.
 */
private function aplicarMayusculas($valor)
{
    return is_string($valor) ? mb_strtoupper($valor) : $valor;
}

// ===================== MÉTODO descargarExcel MODIFICADO =====================

public function descargarExcel(SolicitudViatico $solicitudViatico)
{
    $solicitudViatico->load(['chofer', 'vehiculo', 'ruta', 'sobrecargos']);

    $tasa = (float) ($solicitudViatico->tasa_cambio_solicitud ?? 0);

    // Baremos activos actuales, usados para reconstruir el desglose unitario
    $baremoPeaje = BaremoPeaje::where('activo', true)->where('vehiculo_id', $solicitudViatico->vehiculo_id)->first();
    $baremoCombustible = BaremoCombustible::where('activo', true)->first();
    $baremoComida = BaremoComida::where('activo', true)->first();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('SOLICITUD VIATICOS');

    // Anchos de columna iniciales (se autoajustarán al final)
    foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
        $sheet->getColumnDimension($col)->setWidth(18);
    }

    // Configurar página para impresión compacta
    $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
    $sheet->getPageSetup()->setFitToWidth(1);
    $sheet->getPageSetup()->setFitToHeight(0);
    $sheet->getPageMargins()->setLeft(0.3);
    $sheet->getPageMargins()->setRight(0.3);
    $sheet->getPageMargins()->setTop(0.5);
    $sheet->getPageMargins()->setBottom(0.5);

    // Estilos
    $estiloTitulo = [
        'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ];
    $estiloSeccion = [
        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '374151']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
    ];
    $estiloEncabezadoTabla = [
        'font' => ['bold' => true, 'color' => ['rgb' => '4B5563']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
    ];
    $estiloCelda = [
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
    ];
    $estiloEtiqueta = ['font' => ['bold' => true]];
    $estiloTotal = [
        'font' => ['bold' => true, 'size' => 11],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
    ];
    $estiloBordeSeccion = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_MEDIUM,
                'color' => ['rgb' => '000000'],
            ],
        ],
    ];

    $fila = 1;

    // ===== ENCABEZADO =====
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", $this->aplicarMayusculas('SOLICITUD DE VIÁTICOS - ' . $solicitudViatico->codigo));
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloTitulo);
    $sheet->getRowDimension($fila)->setRowHeight(24);
    $fila += 2;

    $filaInicioDatos = $fila;

    $sheet->setCellValue("A{$fila}", 'CÓDIGO:');
    $sheet->setCellValue("B{$fila}", $this->aplicarMayusculas($solicitudViatico->codigo));
    $sheet->setCellValue("C{$fila}", 'ESTATUS:');
    $sheet->setCellValue("D{$fila}", $this->aplicarMayusculas($solicitudViatico->estatus));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'FECHA SOLICITUD:');
    $sheet->setCellValue("B{$fila}", optional($solicitudViatico->fecha_solicitud)->format('d/m/Y'));
    $sheet->setCellValue("C{$fila}", 'NÚMERO DE TARJETA:');
    $sheet->setCellValue("D{$fila}", $this->aplicarMayusculas($solicitudViatico->numero_tarjeta ?? 'N/A'));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'TASA DE CAMBIO APLICADA:');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloEtiqueta);
    $sheet->mergeCells("B{$fila}:D{$fila}");
    $textoTasa = 'TASA DÍA: ' . $this->formatearMonto($solicitudViatico->tasa_oficial_dia, 4) . ' + AJUSTE: ' . $this->formatearMonto($solicitudViatico->ajuste_tasa_manual, 4) . ' = ' . $this->formatearMonto($tasa, 4) . ' BS/$';
    $sheet->setCellValue("B{$fila}", $textoTasa);
    $fila++;

    $sheet->setCellValue("A{$fila}", 'NÚMERO DE EXPEDIENTE:');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloEtiqueta);
    $sheet->setCellValue("B{$fila}", $this->aplicarMayusculas($solicitudViatico->numero_expediente ?? 'N/A'));
    $fila++;

    $filaFinDatos = $fila - 1;

    // Logo
    $rangoLogo = "E{$filaInicioDatos}:F{$filaFinDatos}";
    $sheet->mergeCells($rangoLogo);

    $logoPath = public_path('img/logo.png');
    if (file_exists($logoPath)) {
        for ($i = $filaInicioDatos; $i <= $filaFinDatos; $i++) {
            $sheet->getRowDimension($i)->setRowHeight(30);
        }

        $anchoCol = 18 * 7 + 5;
        $anchoRecuadro = $anchoCol * 2;
        $altoFila = 30 * 1.333;
        $altoRecuadro = $altoFila * ($filaFinDatos - $filaInicioDatos + 1);

        $margen = 6;
        $anchoUtil = $anchoRecuadro - 2 * $margen;
        $altoUtil = $altoRecuadro - 2 * $margen;

        list($imgWidth, $imgHeight) = getimagesize($logoPath);
        $ratio = $imgWidth / $imgHeight;

        if ($anchoUtil / $altoUtil > $ratio) {
            $newHeight = $altoUtil;
            $newWidth = $altoUtil * $ratio;
        } else {
            $newWidth = $anchoUtil;
            $newHeight = $anchoUtil / $ratio;
        }

        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('LOGO EMPRESA');
        $drawing->setDescription('LOGO DE LA EMPRESA');
        $drawing->setPath($logoPath);
        $drawing->setResizeProportional(false);
        $drawing->setWidth((int)$newWidth);
        $drawing->setHeight((int)$newHeight);

        $offsetX = (int)(($anchoRecuadro - $newWidth) / 2);
        $drawing->setOffsetX($offsetX);
        $offsetY = (int)(($altoRecuadro - $newHeight) / 2);
        $drawing->setOffsetY($offsetY);

        $drawing->setCoordinates("E{$filaInicioDatos}");
        $drawing->setWorksheet($sheet);
    }

    $sheet->getStyle($rangoLogo)->applyFromArray([
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_MEDIUM,
                'color' => ['rgb' => '000000'],
            ],
        ],
    ]);

    $fila += 2;

    // ===== SECCIÓN 1: INFORMACIÓN OPERATIVA =====
    $inicioSeccion = $fila;
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", 'SECCIÓN 1: INFORMACIÓN OPERATIVA');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    $sheet->setCellValue("A{$fila}", 'CHOFER:');
    $sheet->setCellValue("B{$fila}", $this->aplicarMayusculas(trim(($solicitudViatico->chofer->nombres ?? '') . ' ' . ($solicitudViatico->chofer->apellidos ?? ''))));
    $sheet->setCellValue("C{$fila}", 'VEHÍCULO:');
    $sheet->setCellValue("D{$fila}", $this->aplicarMayusculas($solicitudViatico->vehiculo->placa ?? 'N/A'));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'RUTA:');
    $sheet->setCellValue("B{$fila}", $this->aplicarMayusculas($solicitudViatico->ruta->nombre ?? 'N/A'));
    $sheet->setCellValue("C{$fila}", 'DÍAS DE VIAJE:');
    $sheet->setCellValue("D{$fila}", $solicitudViatico->dias_viaje); // entero, no necesita formato
    $fila++;

    $sheet->setCellValue("A{$fila}", 'FECHA SALIDA:');
    $sheet->setCellValue("B{$fila}", optional($solicitudViatico->fecha_salida)->format('d/m/Y'));
    $sheet->setCellValue("C{$fila}", 'RETORNO ESTIMADO:');
    $sheet->setCellValue("D{$fila}", $solicitudViatico->fecha_retorno_estimado ? $solicitudViatico->fecha_retorno_estimado->format('d/m/Y') : 'N/A');
    $fila++;

    $finSeccion = $fila - 1;
    $sheet->getStyle("A{$inicioSeccion}:F{$finSeccion}")->applyFromArray($estiloBordeSeccion);
    $fila += 2;

    // ===== SECCIÓN 2: BAREMOS DE PEAJE =====
    $sobrecargoPeaje = $solicitudViatico->sobrecargos->firstWhere('tipo_baremo', 'peaje');
    $costoPeajeUnit = (float) ($baremoPeaje->costo_peaje ?? 0);
    $numeroPeajes = (int) ($solicitudViatico->ruta->numero_peajes ?? 0);

    $inicioSeccion = $fila;
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", 'SECCIÓN 2: BAREMOS DE PEAJE');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    $headers = ['COSTO POR PEAJE (USD)', 'COSTO POR PEAJE (BS)', 'CANTIDAD DE PEAJES', 'MONTO TOTAL (USD)', 'MONTO TOTAL (BS)'];
    $col = 'A';
    foreach ($headers as $h) {
        $sheet->setCellValue("{$col}{$fila}", $h);
        $col++;
    }
    $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estiloEncabezadoTabla);
    $fila++;

    $sheet->setCellValue("A{$fila}", $this->formatearMonto($costoPeajeUnit));
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($costoPeajeUnit * $tasa));
    $sheet->setCellValue("C{$fila}", $numeroPeajes);
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->monto_peaje_precargado));
    $sheet->setCellValue("E{$fila}", $this->formatearMonto($solicitudViatico->monto_peaje_precargado_bs));
    $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estiloCelda);
    $fila++;

    if ($sobrecargoPeaje) {
        $texto = 'SOBRECARGO: +$' . $this->formatearMonto($sobrecargoPeaje->monto) . ' — ' . $this->aplicarMayusculas($sobrecargoPeaje->motivo);
        $sheet->setCellValue("A{$fila}", $texto);
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $fila++;
    }
    $finSeccion = $fila - 1;
    $sheet->getStyle("A{$inicioSeccion}:F{$finSeccion}")->applyFromArray($estiloBordeSeccion);
    $fila += 2;

    // ===== SECCIÓN 3: BAREMOS DE COMIDA =====
    $sobrecargoComida = $solicitudViatico->sobrecargos->firstWhere('tipo_baremo', 'comida');

    $inicioSeccion = $fila;
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", 'SECCIÓN 3: BAREMOS DE COMIDA');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    $headers = ['DÍA', 'FECHA', 'DESAYUNO (USD)', 'ALMUERZO (USD)', 'CENA (USD)', 'SUBTOTAL DÍA (USD)'];
    $col = 'A';
    foreach ($headers as $h) {
        $sheet->setCellValue("{$col}{$fila}", $h);
        $col++;
    }
    $sheet->getStyle("A{$fila}:F{$fila}")->applyFromArray($estiloEncabezadoTabla);
    $fila++;

    $totalComidaUsd = 0;
    $detalleComidas = $solicitudViatico->detalle_comidas ?? [];

    foreach ($detalleComidas as $dia) {
        $desayuno = !empty($dia['desayuno']) ? (float) ($baremoComida->monto_desayuno ?? 0) : 0;
        $almuerzo = !empty($dia['almuerzo']) ? (float) ($baremoComida->monto_almuerzo ?? 0) : 0;
        $cena = !empty($dia['cena']) ? (float) ($baremoComida->monto_cena ?? 0) : 0;
        $subtotal = $desayuno + $almuerzo + $cena;
        $totalComidaUsd += $subtotal;

        $sheet->setCellValue("A{$fila}", $dia['dia'] ?? '');
        $sheet->setCellValue("B{$fila}", $dia['fecha'] ?? '');
        $sheet->setCellValue("C{$fila}", $desayuno > 0 ? $this->formatearMonto($desayuno) : '—');
        $sheet->setCellValue("D{$fila}", $almuerzo > 0 ? $this->formatearMonto($almuerzo) : '—');
        $sheet->setCellValue("E{$fila}", $cena > 0 ? $this->formatearMonto($cena) : '—');
        $sheet->setCellValue("F{$fila}", $this->formatearMonto($subtotal));
        $sheet->getStyle("A{$fila}:F{$fila}")->applyFromArray($estiloCelda);
        $fila++;
    }

    $sheet->setCellValue("A{$fila}", 'TOTAL COMIDA');
    $sheet->mergeCells("A{$fila}:E{$fila}");
    $sheet->setCellValue("F{$fila}", $this->formatearMonto($solicitudViatico->monto_comida_precargado));
    $sheet->getStyle("A{$fila}:F{$fila}")->applyFromArray($estiloTotal);
    $fila++;

    $sheet->setCellValue("A{$fila}", 'TOTAL COMIDA (BS)');
    $sheet->mergeCells("A{$fila}:E{$fila}");
    $sheet->setCellValue("F{$fila}", $this->formatearMonto($solicitudViatico->monto_comida_precargado_bs));
    $sheet->getStyle("A{$fila}:F{$fila}")->applyFromArray($estiloTotal);
    $fila++;

    if ($sobrecargoComida) {
        $texto = 'SOBRECARGO: +$' . $this->formatearMonto($sobrecargoComida->monto) . ' — ' . $this->aplicarMayusculas($sobrecargoComida->motivo);
        $sheet->setCellValue("A{$fila}", $texto);
        $sheet->mergeCells("A{$fila}:F{$fila}");
        $fila++;
    }
    $finSeccion = $fila - 1;
    $sheet->getStyle("A{$inicioSeccion}:F{$finSeccion}")->applyFromArray($estiloBordeSeccion);
    $fila += 2;

    // ===== SECCIÓN 4: BAREMOS DE COMBUSTIBLE =====
    $rendimiento = (float) ($solicitudViatico->vehiculo->promedio_consumo_cache ?? 0);
    $distanciaRuta = (float) ($solicitudViatico->ruta->distancia_estimada_km ?? 0);
    $litrosDisponibles = (float) $solicitudViatico->litros_disponibles;
    $litrosNecesarios = $rendimiento > 0 ? ($distanciaRuta / $rendimiento) : 0;
    $litrosFaltantes = max(0, $litrosNecesarios - $litrosDisponibles);
    $precioLitro = (float) ($baremoCombustible->precio_litro ?? 0);
    $sobrecargoCombustible = $solicitudViatico->sobrecargos->firstWhere('tipo_baremo', 'combustible');

    $autonomiaActualKm = $litrosDisponibles * $rendimiento;
    $kmConSurtido = ($litrosDisponibles + $litrosFaltantes) * $rendimiento;
    $requiereRecarga = $litrosFaltantes > 0;

    $inicioSeccion = $fila;
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", 'SECCIÓN 4: BAREMOS DE COMBUSTIBLE');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    $sheet->setCellValue("A{$fila}", 'LITROS DISPONIBLES AL SALIR:');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($litrosDisponibles) . ' L');
    $sheet->setCellValue("C{$fila}", 'RENDIMIENTO DEL VEHÍCULO:');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($rendimiento) . ' KM/L');
    $fila++;

    $sheet->setCellValue("A{$fila}", 'AUTONOMÍA ACTUAL (CON LO DISPONIBLE):');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($autonomiaActualKm) . ' KM');
    $sheet->setCellValue("C{$fila}", 'DISTANCIA DE LA RUTA:');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($distanciaRuta) . ' KM');
    $fila++;

    $sheet->setCellValue("A{$fila}", 'DEBERÍA RODAR CON EL SURTIDO COMPLETO:');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($kmConSurtido) . ' KM');
    $sheet->setCellValue("C{$fila}", 'RECARGA DE COMBUSTIBLE:');
    $sheet->setCellValue("D{$fila}", $requiereRecarga ? '⚠️ SÍ AMERITA RECARGA' : '✅ NO AMERITA (AUTONOMÍA SUFICIENTE)');
    $sheet->getStyle("D{$fila}")->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => $requiereRecarga ? '991B1B' : '065F46']],
    ]);
    $fila += 2;

    $headers = ['PRECIO/LITRO (USD)', 'PRECIO/LITRO (BS)', 'LITROS FALTANTES', 'MONTO TOTAL (USD)', 'MONTO TOTAL (BS)'];
    $col = 'A';
    foreach ($headers as $h) {
        $sheet->setCellValue("{$col}{$fila}", $h);
        $col++;
    }
    $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estiloEncabezadoTabla);
    $fila++;

    $sheet->setCellValue("A{$fila}", $this->formatearMonto($precioLitro, 4));
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($precioLitro * $tasa, 4));
    $sheet->setCellValue("C{$fila}", $this->formatearMonto($litrosFaltantes));
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->monto_combustible_precargado));
    $sheet->setCellValue("E{$fila}", $this->formatearMonto($solicitudViatico->monto_combustible_precargado_bs));
    $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estiloCelda);
    $fila++;

    if ($sobrecargoCombustible) {
        $texto = 'SOBRECARGO: +$' . $this->formatearMonto($sobrecargoCombustible->monto) . ' — ' . $this->aplicarMayusculas($sobrecargoCombustible->motivo);
        $sheet->setCellValue("A{$fila}", $texto);
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $fila++;
    }
    $finSeccion = $fila - 1;
    $sheet->getStyle("A{$inicioSeccion}:F{$finSeccion}")->applyFromArray($estiloBordeSeccion);
    $fila += 2;

    // ===== SECCIÓN 5: TOTAL A PAGAR =====
    $inicioSeccion = $fila;
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", 'SECCIÓN 5: TOTAL A PAGAR');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    $sheet->setCellValue("A{$fila}", 'CALETERO (USD):');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($solicitudViatico->monto_caletero_precargado));
    $sheet->setCellValue("C{$fila}", 'CALETERO (BS):');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->monto_caletero_precargado_bs));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'OTROS (USD):');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($solicitudViatico->monto_otros_precargado));
    $sheet->setCellValue("C{$fila}", 'OTROS (BS):');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->monto_otros_precargado_bs));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'TOTAL VIÁTICOS (BS):');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($solicitudViatico->monto_total_precargado_bs));
    $sheet->setCellValue("C{$fila}", 'TOTAL VIÁTICOS (USD):');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->monto_total_precargado));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'SALDO EN TARJETA (BS):');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto($solicitudViatico->saldo_tarjeta_bs));
    $sheet->setCellValue("C{$fila}", 'SALDO EN TARJETA (USD EQUIV.):');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->saldo_tarjeta_usd));
    $fila++;

    $sheet->setCellValue("A{$fila}", 'MONTO A DEPOSITAR (BS):');
    $sheet->setCellValue("B{$fila}", $this->formatearMonto(round((float) $solicitudViatico->monto_a_depositar * $tasa, 2)));
    $sheet->setCellValue("C{$fila}", 'MONTO A DEPOSITAR (USD):');
    $sheet->setCellValue("D{$fila}", $this->formatearMonto($solicitudViatico->monto_a_depositar));
    $sheet->getStyle("A{$fila}:D{$fila}")->applyFromArray($estiloTotal);
    $fila++;

    // Observaciones
    $sheet->setCellValue("A{$fila}", 'OBSERVACIONES:');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloEtiqueta);
    $sheet->mergeCells("B{$fila}:F{$fila}");
    $sheet->getStyle("B{$fila}:F{$fila}")->applyFromArray([
        'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    ]);
    $sheet->getRowDimension($fila)->setRowHeight(30);
    $fila++;

    $finSeccion = $fila - 1;
    $sheet->getStyle("A{$inicioSeccion}:F{$finSeccion}")->applyFromArray($estiloBordeSeccion);
    $fila += 2;

    // ===== COMPROBANTE DE TARJETA =====
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", $this->aplicarMayusculas('COMPROBANTE DE TARJETA - N° ' . ($solicitudViatico->numero_tarjeta ?? 'N/A')));
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    if ($solicitudViatico->foto_comprobante && Storage::disk('public')->exists($solicitudViatico->foto_comprobante)) {
        $rutaImagen = Storage::disk('public')->path($solicitudViatico->foto_comprobante);

        list($imgWidth, $imgHeight) = getimagesize($rutaImagen);

        $anchoMax = 6 * (18 * 7 + 5);
        $altoMax = 280;

        $ratio = $imgWidth / $imgHeight;

        if ($imgWidth > $anchoMax || $imgHeight > $altoMax) {
            if ($anchoMax / $altoMax > $ratio) {
                $newHeight = $altoMax;
                $newWidth = $altoMax * $ratio;
            } else {
                $newWidth = $anchoMax;
                $newHeight = $anchoMax / $ratio;
            }
        } else {
            $newWidth = $imgWidth;
            $newHeight = $imgHeight;
        }

        $drawing = new Drawing();
        $drawing->setName('COMPROBANTE');
        $drawing->setDescription('COMPROBANTE DE TARJETA');
        $drawing->setPath($rutaImagen);
        $drawing->setResizeProportional(false);
        $drawing->setWidth((int)$newWidth);
        $drawing->setHeight((int)$newHeight);

        $offsetX = (int)(($anchoMax - $newWidth) / 2);
        $drawing->setOffsetX($offsetX);
        $drawing->setOffsetY(0);

        $drawing->setCoordinates("A{$fila}");
        $drawing->setWorksheet($sheet);

        $altoFilaPx = 20;
        $filasNecesarias = (int)ceil($newHeight / $altoFilaPx) + 2;
        $fila += $filasNecesarias;
    } else {
        $sheet->setCellValue("A{$fila}", 'SIN COMPROBANTE ADJUNTO.');
        $fila++;
    }

    // ===== FIRMAS =====
    $fila += 2;
    $sheet->mergeCells("A{$fila}:F{$fila}");
    $sheet->setCellValue("A{$fila}", 'FIRMAS');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloSeccion);
    $fila++;

    $sheet->setCellValue("A{$fila}", 'ELABORADO POR:');
    $sheet->setCellValue("C{$fila}", 'RECIBIDO POR:');
    $sheet->setCellValue("E{$fila}", 'AUTORIZADO POR:');
    $sheet->getStyle("A{$fila}")->applyFromArray($estiloEtiqueta);
    $sheet->getStyle("C{$fila}")->applyFromArray($estiloEtiqueta);
    $sheet->getStyle("E{$fila}")->applyFromArray($estiloEtiqueta);
    $fila++;

    $sheet->mergeCells("A{$fila}:B{$fila}");
    $sheet->mergeCells("C{$fila}:D{$fila}");
    $sheet->mergeCells("E{$fila}:F{$fila}");
    $sheet->getStyle("A{$fila}:B{$fila}")->applyFromArray([
        'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    ]);
    $sheet->getStyle("C{$fila}:D{$fila}")->applyFromArray([
        'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    ]);
    $sheet->getStyle("E{$fila}:F{$fila}")->applyFromArray([
        'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    ]);
    $sheet->getRowDimension($fila)->setRowHeight(30);
    $fila++;

    // ===== AUTO AJUSTE DE COLUMNAS =====
    foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // ===== DESCARGA =====
    $writer = new Xlsx($spreadsheet);
    $nombreArchivo = "solicitud-viaticos-{$solicitudViatico->codigo}.xlsx";

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
        
    }
    
 }