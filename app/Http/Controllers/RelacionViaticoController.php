<?php

namespace App\Http\Controllers;

use App\Models\RelacionViatico;
use App\Models\RelacionViaticoGasto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Services\TasaCambioService;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use App\Models\ControlViaje;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;


class RelacionViaticoController extends Controller
{

  public function __construct(private TasaCambioService $tasaCambioService) {}

    public function index(Request $request)
    {
        $query = RelacionViatico::with(['solicitud.chofer', 'solicitud.vehiculo']);

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function show(RelacionViatico $relacionViatico)
    {
        $relacionViatico->load([
            'solicitud.chofer',
            'solicitud.vehiculo',
            'solicitud.ruta',
            'gastos' => fn ($q) => $q->orderBy('fecha_gasto'),
            'revisadoPor',
        ]);

        return response()->json([
            ...$relacionViatico->toArray(),
            'comparativo' => $this->comparativoPorCategoria($relacionViatico),
        ]);
    }

    /**
     * Devuelve (o crea de forma idempotente) la rendición asociada a una solicitud.
     * Útil para navegar desde el detalle de la solicitud al módulo de rendiciones.
     */
    public function porSolicitud(int $solicitudId)
    {
        $relacion = RelacionViatico::firstOrCreate(
            ['solicitud_viatico_id' => $solicitudId],
            ['estatus' => 'en_progreso', 'total_gastado' => 0, 'saldo_restante' => 0]
        );

        return response()->json(['id' => $relacion->id]);
    }

public function agregarGasto(Request $request, RelacionViatico $relacionViatico)
{
    abort_if($relacionViatico->estatus === 'aprobada', 422, 'La rendición ya fue aprobada, no se pueden agregar gastos.');

    $validated = $request->validate([
        'tipo_gasto' => ['required', 'in:comida,peaje,combustible,caletero,comision_transferencia,otros'],
        'fecha_gasto' => ['required', 'date'],
        'monto_bs' => ['required', 'numeric', 'gt:0'],
        'descripcion' => ['nullable', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($validated, $relacionViatico) {
        $relacionViatico->loadMissing('solicitud');

        // La rendición usa SIEMPRE la misma tasa congelada en la solicitud original,
        // sin importar la fecha en que se registre cada gasto.
        $tasa = (float) $relacionViatico->solicitud->tasa_cambio_solicitud;

        $relacionViatico->gastos()->create([
            'tipo_gasto' => $validated['tipo_gasto'],
            'fecha_gasto' => $validated['fecha_gasto'],
            'monto_bs' => $validated['monto_bs'],
            'tasa_cambio' => $tasa,
            'monto_usd' => $tasa > 0 ? round($validated['monto_bs'] / $tasa, 2) : 0,
            'descripcion' => $validated['descripcion'] ?? null,
        ]);

        $this->recalcularTotales($relacionViatico);
    });

    return response()->json($this->showResponse($relacionViatico->fresh()));
}


    public function eliminarGasto(RelacionViatico $relacionViatico, RelacionViaticoGasto $gasto)
    {
        // ... SIN CAMBIOS
        abort_unless($gasto->relacion_viatico_id === $relacionViatico->id, 404);
        abort_if($relacionViatico->estatus === 'aprobada', 422, 'La rendición ya fue aprobada, no se pueden eliminar gastos.');

        DB::transaction(function () use ($gasto, $relacionViatico) {
            $gasto->delete();
            $this->recalcularTotales($relacionViatico);
        });

        return response()->json($this->showResponse($relacionViatico->fresh()));
    }


    public function subirFotoSaldo(Request $request, RelacionViatico $relacionViatico, string $momento)
    {
        abort_unless(in_array($momento, ['inicial', 'final']), 404);

        $validated = $request->validate([
            'foto' => ['required', 'image', 'max:5120'],
        ]);

        $campo = $momento === 'inicial' ? 'foto_saldo_inicial' : 'foto_saldo_final';

        if ($relacionViatico->{$campo}) {
            Storage::disk('public')->delete($relacionViatico->{$campo});
        }

        $ruta = $request->file('foto')->store('relacion-viaticos', 'public');

        $relacionViatico->update([$campo => $ruta]);

        return response()->json($this->showResponse($relacionViatico->fresh()));
    }

    public function enviarRevision(RelacionViatico $relacionViatico)
    {
        abort_unless($relacionViatico->estatus === 'en_progreso', 422, 'La rendición ya fue enviada a revisión.');

        $relacionViatico->update(['estatus' => 'pendiente_revision']);

        return response()->json($this->showResponse($relacionViatico->fresh()));
    }

    public function revisar(Request $request, RelacionViatico $relacionViatico)
    {
        abort_unless($relacionViatico->estatus === 'pendiente_revision', 422, 'Esta rendición no está pendiente de revisión.');

        $request->validate([
            'estatus' => ['required', 'in:aprobada,rechazada'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $relacionViatico->update([
            'estatus' => $request->estatus,
            'revisado_por' => $request->user()->id,
            'revisado_at' => now(),
            'observaciones' => $request->observaciones,
        ]);

        if ($request->estatus === 'aprobada') {
            $relacionViatico->solicitud->update(['estatus' => 'cerrada']);
        }

        return response()->json($this->showResponse($relacionViatico->fresh()));
    }

public function descargarExcel(RelacionViatico $relacionViatico)
{
    $relacionViatico->load([
        'solicitud.chofer',
        'solicitud.vehiculo',
        'solicitud.ruta',
        'gastos' => fn ($q) => $q->orderBy('fecha_gasto'),
    ]);

    $comparativo = $this->comparativoPorCategoria($relacionViatico);

    $controlViaje = ControlViaje::with(['surtidos' => fn ($q) => $q->orderBy('fecha_surtido')])
        ->where('relacion_viatico_id', $relacionViatico->id)
        ->first();

    $spreadsheet = new Spreadsheet();
    $spreadsheet->removeSheetByIndex(0);

    $this->hojaSaldoInicial($spreadsheet, $relacionViatico);
    $this->hojaRelacionGastos($spreadsheet, $relacionViatico, $comparativo);
    $this->hojaResumenCombustible($spreadsheet, $controlViaje);
    $this->hojaSaldoFinal($spreadsheet, $relacionViatico);

    $spreadsheet->setActiveSheetIndex(0);

    $writer = new Xlsx($spreadsheet);
    $nombreArchivo = "rendicion-viaticos-{$relacionViatico->solicitud->codigo}.xlsx";

    return response()->streamDownload(function () use ($writer) {
        $writer->save('php://output');
    }, $nombreArchivo, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
}

// ===================== ESTILOS COMPARTIDOS =====================

private function estilos(): array
{
    return [
        'titulo' => [
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ],
        'seccion' => [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
        ],
        'encabezadoTabla' => [
            'font' => ['bold' => true, 'color' => ['rgb' => '4B5563']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ],
        'celda' => [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ],
        'etiqueta' => ['font' => ['bold' => true]],
        'total' => [
            'font' => ['bold' => true, 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
        ],
        'positivo' => ['font' => ['bold' => true, 'color' => ['rgb' => '065F46']]],
        'negativo' => ['font' => ['bold' => true, 'color' => ['rgb' => '991B1B']]],
    ];
}

/**
 * Inserta una imagen desde el disco 'public' en la celda indicada.
 * Devuelve el número aproximado de filas que ocupa, para saber cuánto
 * avanzar el cursor de escritura antes de seguir escribiendo debajo.
 */
private function insertarImagen(Worksheet $sheet, ?string $rutaRelativa, string $coordenada, int $alturaPx = 220): int
{
    if (!$rutaRelativa || !Storage::disk('public')->exists($rutaRelativa)) {
        $sheet->setCellValue($coordenada, 'Sin imagen adjunta.');
        return 2;
    }

    $drawing = new Drawing();
    $drawing->setPath(Storage::disk('public')->path($rutaRelativa));
    $drawing->setHeight($alturaPx);
    $drawing->setCoordinates($coordenada);
    $drawing->setWorksheet($sheet);

    // Aproximación: cada fila por defecto mide ~20px, dejamos un pequeño margen extra.
    return (int) ceil($alturaPx / 20) + 2;
}

    private function etiquetaTipoGasto(string $tipo): string
        {
            $etiquetas = [
                'comida' => 'Comida',
                'peaje' => 'Peaje',
                'combustible' => 'Combustible',
                'caletero' => 'Caletero',
                'comision_transferencia' => 'Comisión / Transferencia',
                'otros' => 'Otros',
            ];
            return $etiquetas[$tipo] ?? $tipo;
        }

    /**
     * Recalcula el total gastado y el saldo restante en base a los gastos
     * individuales registrados, comparándolos contra el dinero disponible
     * en la tarjeta (saldo inicial + recargos) de la solicitud.
     */
    private function recalcularTotales(RelacionViatico $relacionViatico): void
    {
        $relacionViatico->loadMissing('solicitud');

        $totalGastadoUsd = $relacionViatico->gastos()->sum('monto_usd');
        $dineroDisponibleUsd = $relacionViatico->solicitud->saldo_tarjeta_usd + $relacionViatico->solicitud->recargos_tarjeta_usd;

        $relacionViatico->update([
            'total_gastado' => $totalGastadoUsd,
            'saldo_restante' => $dineroDisponibleUsd - $totalGastadoUsd,
        ]);
    }

    /**
     * Compara lo gastado por categoría contra lo precargado en la solicitud
     * (solo aplica a peaje, comida y combustible, que son las categorías
     * que tienen un monto precargado en la solicitud original).
     */
    private function comparativoPorCategoria(RelacionViatico $relacionViatico): array
    {
        $relacionViatico->loadMissing(['solicitud', 'gastos']);
        $solicitud = $relacionViatico->solicitud;
        $tasa = (float) $solicitud->tasa_cambio_solicitud;

        $gastadoPorTipoUsd = $relacionViatico->gastos
            ->groupBy('tipo_gasto')
            ->map(fn ($grupo) => (float) $grupo->sum('monto_usd'));

        $gastadoPorTipoBs = $relacionViatico->gastos
            ->groupBy('tipo_gasto')
            ->map(fn ($grupo) => (float) $grupo->sum('monto_bs'));

        $categorias = [
            'peaje' => (float) $solicitud->monto_peaje_precargado,
            'comida' => (float) $solicitud->monto_comida_precargado,
            'combustible' => (float) $solicitud->monto_combustible_precargado,
            'caletero' => (float) $solicitud->monto_caletero_precargado,
            'otros' => (float) $solicitud->monto_otros_precargado,
        ];

        $comparativo = [];
        foreach ($categorias as $tipo => $precargado) {
            $gastadoUsd = (float) ($gastadoPorTipoUsd[$tipo] ?? 0);
            $gastadoBs = (float) ($gastadoPorTipoBs[$tipo] ?? 0);
            $precargadoBs = $tasa > 0 ? $precargado * $tasa : null;
            $diferenciaUsd = round($precargado - $gastadoUsd, 2);
            $diferenciaBs = ($precargadoBs !== null) ? round($precargadoBs - $gastadoBs, 2) : null;

            $comparativo[$tipo] = [
                // Claves antiguas para compatibilidad con el frontend
                'precargado' => round($precargado, 2),
                'gastado' => round($gastadoUsd, 2),
                'diferencia' => $diferenciaUsd,
                // Claves nuevas para el Excel
                'precargado_usd' => round($precargado, 2),
                'precargado_bs' => $precargadoBs !== null ? round($precargadoBs, 2) : null,
                'gastado_usd' => round($gastadoUsd, 2),
                'gastado_bs' => round($gastadoBs, 2),
                'diferencia_usd' => $diferenciaUsd,
                'diferencia_bs' => $diferenciaBs,
            ];
        }

        // Categoría sin precargado
        $gastadoUsd = (float) ($gastadoPorTipoUsd['comision_transferencia'] ?? 0);
        $gastadoBs = (float) ($gastadoPorTipoBs['comision_transferencia'] ?? 0);
        $comparativo['comision_transferencia'] = [
            'precargado' => null,
            'gastado' => round($gastadoUsd, 2),
            'diferencia' => null,
            'precargado_usd' => null,
            'precargado_bs' => null,
            'gastado_usd' => round($gastadoUsd, 2),
            'gastado_bs' => round($gastadoBs, 2),
            'diferencia_usd' => null,
            'diferencia_bs' => null,
        ];

        return $comparativo;
    }

    private function showResponse(RelacionViatico $relacionViatico): array
    {
        $relacionViatico->load([
            'solicitud.chofer',
            'solicitud.vehiculo',
            'solicitud.ruta',
            'gastos' => fn ($q) => $q->orderBy('fecha_gasto'),
            'revisadoPor',
        ]);

        return [
            ...$relacionViatico->toArray(),
            'comparativo' => $this->comparativoPorCategoria($relacionViatico),
        ];
    }

        public function listarParaSeleccion()
    {
        $relaciones = RelacionViatico::query()
            ->whereIn('estatus', ['en_progreso', 'pendiente_revision'])
            ->with(['solicitud.chofer', 'solicitud.vehiculo'])
            ->get()
            ->map(fn($relacion) => [
                'id' => $relacion->id,
                'codigo_solicitud' => $relacion->solicitud->codigo ?? 'N/A',
                'chofer' => trim(($relacion->solicitud->chofer->nombres ?? '') . ' ' . ($relacion->solicitud->chofer->apellidos ?? '')),
                'vehiculo' => $relacion->solicitud->vehiculo->placa ?? 'N/A',
                'estatus' => $relacion->estatus,
            ]);

        return response()->json($relaciones);

    }

        private function formatearMonto(?float $valor): string
    {
        return $valor !== null ? number_format($valor, 2, ',', '.') : '—';
    }

    private function formatearMontoDoble(?float $usd, ?float $bs): string
    {
        $usdStr = $this->formatearMonto($usd);
        $bsStr = $this->formatearMonto($bs);
        return $usdStr . ' USD' . ($bs !== null ? ' / ' . $bsStr . ' BS' : '');
    }

    /**
     * Aplica bordes finos (thin) y de color negro a un rango.
     */
    private function aplicarBordesFinos(Worksheet $sheet, string $range): void
    {
        $styleArray = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];
        $sheet->getStyle($range)->applyFromArray($styleArray);
    }

    

        // ===================== DESCARGAR EXCEL =====================

    // ===================== HOJA 1: SALDO INICIAL =====================

    private function hojaSaldoInicial(Spreadsheet $spreadsheet, RelacionViatico $relacionViatico): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('1. SALDO INICIAL');
        $estilos = $this->estilos();

        foreach (['A', 'B', 'C', 'D'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(24);
        }

        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'COMPROBANTE DE SALDO ANTES DEL VIAJE');
        $sheet->getStyle('A1')->applyFromArray($estilos['titulo']);
        $this->aplicarBordesFinos($sheet, 'A1:D1');
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->setCellValue('A3', 'SOLICITUD:');
        $sheet->setCellValue('B3', strtoupper($relacionViatico->solicitud->codigo));
        $sheet->setCellValue('C3', 'NÚMERO DE TARJETA:');
        $sheet->setCellValue('D3', strtoupper($relacionViatico->solicitud->numero_tarjeta ?? 'N/A'));
        $this->aplicarBordesFinos($sheet, 'A3:D3');

        $this->insertarImagen($sheet, $relacionViatico->foto_saldo_inicial, 'A5');
    }

    // ===================== HOJA 2: RELACIÓN DE GASTOS =====================

    private function hojaRelacionGastos(Spreadsheet $spreadsheet, RelacionViatico $relacionViatico, array $comparativo): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('2. RELACION DE GASTOS');
        $estilos = $this->estilos();
        $solicitud = $relacionViatico->solicitud;
        $tasa = (float) $solicitud->tasa_cambio_solicitud;

        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(24);
        }

        $fila = 1;

        // Título
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $sheet->setCellValue("A{$fila}", 'RELACIÓN DE VIÁTICOS - ' . strtoupper($solicitud->codigo));
        $sheet->getStyle("A{$fila}")->applyFromArray($estilos['titulo']);
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $sheet->getRowDimension($fila)->setRowHeight(24);
        $fila += 2;

        // Información general
        $sheet->setCellValue("A{$fila}", 'CHOFER:');
        $sheet->setCellValue("B{$fila}", strtoupper(trim(($solicitud->chofer->nombres ?? '') . ' ' . ($solicitud->chofer->apellidos ?? ''))));
        $sheet->setCellValue("C{$fila}", 'VEHÍCULO:');
        $sheet->setCellValue("D{$fila}", strtoupper($solicitud->vehiculo->placa ?? 'N/A'));
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $sheet->setCellValue("A{$fila}", 'RUTA:');
        $sheet->setCellValue("B{$fila}", strtoupper($solicitud->ruta->nombre ?? 'N/A'));
        $sheet->setCellValue("C{$fila}", 'NÚMERO DE TARJETA:');
        $sheet->setCellValue("D{$fila}", strtoupper($solicitud->numero_tarjeta ?? 'N/A'));
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila += 2;

        // ===== Gastos agrupados por tipo =====
        $gastosPorTipo = $relacionViatico->gastos->groupBy('tipo_gasto');
        $ordenTipos = ['peaje', 'comida', 'combustible', 'caletero', 'comision_transferencia', 'otros'];

        foreach ($ordenTipos as $tipo) {
            $grupo = $gastosPorTipo->get($tipo);
            if (!$grupo || $grupo->isEmpty()) continue;

            $sheet->mergeCells("A{$fila}:E{$fila}");
            $sheet->setCellValue("A{$fila}", strtoupper($this->etiquetaTipoGasto($tipo)));
            $sheet->getStyle("A{$fila}")->applyFromArray($estilos['seccion']);
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            $fila++;

            $headers = ['FECHA', 'DESCRIPCIÓN', 'MONTO (BS)', 'TASA APLICADA', 'MONTO (USD)'];
            $col = 'A';
            foreach ($headers as $h) {
                $sheet->setCellValue("{$col}{$fila}", $h);
                $col++;
            }
            $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estilos['encabezadoTabla']);
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            $fila++;

            $subtotalBs = 0;
            $subtotalUsd = 0;

            foreach ($grupo as $gasto) {
                $sheet->setCellValue("A{$fila}", $gasto->fecha_gasto->format('d/m/Y'));
                $sheet->setCellValue("B{$fila}", strtoupper($gasto->descripcion ?: '—'));
                $sheet->setCellValue("C{$fila}", $this->formatearMonto((float) $gasto->monto_bs));
                $sheet->setCellValue("D{$fila}", number_format((float) $gasto->tasa_cambio, 4, ',', '.'));
                $sheet->setCellValue("E{$fila}", $this->formatearMonto((float) $gasto->monto_usd));
                $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
                $subtotalBs += (float) $gasto->monto_bs;
                $subtotalUsd += (float) $gasto->monto_usd;
                $fila++;
            }

            $sheet->setCellValue("A{$fila}", 'SUBTOTAL ' . strtoupper($this->etiquetaTipoGasto($tipo)));
            $sheet->mergeCells("A{$fila}:B{$fila}");
            $sheet->setCellValue("C{$fila}", $this->formatearMonto($subtotalBs));
            $sheet->setCellValue("E{$fila}", $this->formatearMonto($subtotalUsd));
            $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estilos['total']);
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            $fila += 2;
        }

        // ===== Resumen comparativo vs. lo precargado =====
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $sheet->setCellValue("A{$fila}", 'RESUMEN: PRECARGADO EN SOLICITUD VS. GASTADO EN RENDICIÓN (USD / BS)');
        $sheet->getStyle("A{$fila}")->applyFromArray($estilos['seccion']);
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $headers = ['CATEGORÍA', 'PRECARGADO (USD / BS)', 'GASTADO (USD / BS)', 'DIFERENCIA (USD / BS)', ''];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue("{$col}{$fila}", strtoupper($h));
            $col++;
        }
        $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estilos['encabezadoTabla']);
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        foreach ($comparativo as $tipo => $datos) {
            $categoria = strtoupper($this->etiquetaTipoGasto($tipo));
            $precargado = $this->formatearMontoDoble($datos['precargado_usd'], $datos['precargado_bs']);
            $gastado = $this->formatearMontoDoble($datos['gastado_usd'], $datos['gastado_bs']);
            $diferencia = $this->formatearMontoDoble($datos['diferencia_usd'], $datos['diferencia_bs']);

            $sheet->setCellValue("A{$fila}", $categoria);
            $sheet->setCellValue("B{$fila}", $precargado);
            $sheet->setCellValue("C{$fila}", $gastado);
            $sheet->setCellValue("D{$fila}", $diferencia);
            $sheet->setCellValue("E{$fila}", '');
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");

            if ($datos['diferencia_usd'] !== null) {
                $estiloDiferencia = $datos['diferencia_usd'] >= 0 ? $estilos['positivo'] : $estilos['negativo'];
                $sheet->getStyle("D{$fila}")->applyFromArray($estiloDiferencia);
            }
            $fila++;
        }
        $fila++;

        // ===== Totales generales con conversión a Bs =====
        $totalPrecargadoUsd = (float) $solicitud->monto_total_precargado;
        $totalPrecargadoBs = $tasa > 0 ? $totalPrecargadoUsd * $tasa : null;

        $totalGastadoUsd = (float) $relacionViatico->total_gastado;
        $totalGastadoBs = $tasa > 0 ? $totalGastadoUsd * $tasa : null;

        $saldoRestanteUsd = (float) $relacionViatico->saldo_restante;
        $saldoRestanteBs = $tasa > 0 ? $saldoRestanteUsd * $tasa : null;

        // Fila 1: Total viáticos solicitados
        $sheet->setCellValue("A{$fila}", 'TOTAL VIÁTICOS SOLICITADOS:');
        $sheet->setCellValue("B{$fila}", $this->formatearMonto($totalPrecargadoUsd) . ' USD');
        $sheet->setCellValue("C{$fila}", $this->formatearMonto($totalPrecargadoBs) . ' BS');
        $this->aplicarBordesFinos($sheet, "A{$fila}:C{$fila}");
        $sheet->getStyle("A{$fila}:C{$fila}")->applyFromArray($estilos['etiqueta']);
        $fila++;

        // Fila 2: Total gastado
        $sheet->setCellValue("A{$fila}", 'TOTAL GASTADO EN RENDICIÓN:');
        $sheet->setCellValue("B{$fila}", $this->formatearMonto($totalGastadoUsd) . ' USD');
        $sheet->setCellValue("C{$fila}", $this->formatearMonto($totalGastadoBs) . ' BS');
        $this->aplicarBordesFinos($sheet, "A{$fila}:C{$fila}");
        $sheet->getStyle("A{$fila}:C{$fila}")->applyFromArray($estilos['etiqueta']);
        $fila++;

        // Fila 3: Saldo restante
        $sheet->setCellValue("A{$fila}", 'SALDO RESTANTE:');
        $sheet->setCellValue("B{$fila}", $this->formatearMonto($saldoRestanteUsd) . ' USD');
        $sheet->setCellValue("C{$fila}", $this->formatearMonto($saldoRestanteBs) . ' BS');
        $this->aplicarBordesFinos($sheet, "A{$fila}:C{$fila}");
        $sheet->getStyle("A{$fila}:C{$fila}")->applyFromArray($estilos['total']);
    }

    // ===================== HOJA 3: RESUMEN DE COMBUSTIBLE =====================

    private function hojaResumenCombustible(Spreadsheet $spreadsheet, ?ControlViaje $controlViaje): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('3. RESUMEN COMBUSTIBLE');
        $estilos = $this->estilos();

        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(22);
        }

        $fila = 1;
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $sheet->setCellValue("A{$fila}", 'RESUMEN DE SURTIDO DE COMBUSTIBLE');
        $sheet->getStyle("A{$fila}")->applyFromArray($estilos['titulo']);
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $sheet->getRowDimension($fila)->setRowHeight(24);
        $fila += 2;

        if (!$controlViaje) {
            $sheet->setCellValue("A{$fila}", 'ESTA RENDICIÓN NO TIENE UN VIAJE DE COMBUSTIBLE VINCULADO.');
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            return;
        }

        // Parámetros del viaje
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $sheet->setCellValue("A{$fila}", 'PARÁMETROS DEL VIAJE');
        $sheet->getStyle("A{$fila}")->applyFromArray($estilos['seccion']);
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $sheet->setCellValue("A{$fila}", 'FECHA INICIO:');
        $sheet->setCellValue("B{$fila}", optional($controlViaje->fecha_inicio)->format('d/m/Y H:i'));
        $sheet->setCellValue("C{$fila}", 'FECHA FIN:');
        $sheet->setCellValue("D{$fila}", $controlViaje->fecha_fin ? $controlViaje->fecha_fin->format('d/m/Y H:i') : 'EN CURSO');
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $sheet->setCellValue("A{$fila}", 'KM INICIAL:');
        $sheet->setCellValue("B{$fila}", $controlViaje->km_inicial);
        $sheet->setCellValue("C{$fila}", 'KM FINAL:');
        $sheet->setCellValue("D{$fila}", $controlViaje->km_final ?? '—');
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $sheet->setCellValue("A{$fila}", 'KM RECORRIDO:');
        $sheet->setCellValue("B{$fila}", $controlViaje->km_recorrido ?? '—');
        $sheet->setCellValue("C{$fila}", 'TOTAL LITROS SURTIDOS:');
        $sheet->setCellValue("D{$fila}", $controlViaje->total_surtido ?? '—');
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $sheet->setCellValue("A{$fila}", 'LITROS CONSUMIDOS:');
        $sheet->setCellValue("B{$fila}", $controlViaje->lts_consumidos ?? '—');
        $sheet->setCellValue("C{$fila}", 'RENDIMIENTO (KM/L):');
        $sheet->setCellValue("D{$fila}", $controlViaje->promedio_consumo ?? '—');
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        $margen = $controlViaje->margen_diferencia;
        $sheet->setCellValue("A{$fila}", '% DIFERENCIA VS PROMEDIO HISTÓRICO:');
        $sheet->setCellValue("B{$fila}", $margen !== null ? number_format($margen, 2, ',', '.') . '%' : 'N/A');
        if ($margen !== null) {
            $sheet->getStyle("B{$fila}")->applyFromArray(abs($margen) >= 15 ? $estilos['negativo'] : $estilos['positivo']);
        }
        $sheet->setCellValue("C{$fila}", 'ESTATUS DEL VIAJE:');
        $sheet->setCellValue("D{$fila}", strtoupper(str_replace('_', ' ', $controlViaje->estatus)));
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila += 2;

        // Detalle de surtidos
        $sheet->mergeCells("A{$fila}:E{$fila}");
        $sheet->setCellValue("A{$fila}", 'SURTIDOS REGISTRADOS');
        $sheet->getStyle("A{$fila}")->applyFromArray($estilos['seccion']);
        $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
        $fila++;

        if ($controlViaje->surtidos->isEmpty()) {
            $sheet->setCellValue("A{$fila}", 'NO SE REGISTRARON SURTIDOS EN ESTE VIAJE.');
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            return;
        }

        foreach ($controlViaje->surtidos as $i => $surtido) {
            $headers = ['FECHA', 'KILOMETRAJE', 'MEDIDA ANTES', 'MEDIDA DESPUÉS', 'LITROS SURTIDOS'];
            $col = 'A';
            foreach ($headers as $h) {
                $sheet->setCellValue("{$col}{$fila}", $h);
                $col++;
            }
            $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray($estilos['encabezadoTabla']);
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            $fila++;

            $sheet->setCellValue("A{$fila}", optional($surtido->fecha_surtido)->format('d/m/Y H:i'));
            $sheet->setCellValue("B{$fila}", $surtido->kilometraje_actual);
            $sheet->setCellValue("C{$fila}", $surtido->medida_antes ?? '—');
            $sheet->setCellValue("D{$fila}", $surtido->medida_despues ?? '—');
            $sheet->setCellValue("E{$fila}", $surtido->lts_surtidos);
            $this->aplicarBordesFinos($sheet, "A{$fila}:E{$fila}");
            $fila += 2;

            $fotos = [
                'KILOMETRAJE' => $surtido->foto_kilometraje,
                'FLOTADOR ANTES' => $surtido->foto_flotador_antes,
                'FLOTADOR DESPUÉS' => $surtido->foto_flotador_despues,
                'TICKET' => $surtido->foto_ticket,
                'SURTIDOR' => $surtido->foto_surtidor,
            ];

            $maxFilasFoto = 2;
            $colFoto = 'A';
            foreach ($fotos as $etiqueta => $ruta) {
                $sheet->setCellValue("{$colFoto}{$fila}", $etiqueta);
                $this->aplicarBordesFinos($sheet, "{$colFoto}{$fila}");
                $filasUsadas = $this->insertarImagen($sheet, $ruta, "{$colFoto}" . ($fila + 1), 140);
                $maxFilasFoto = max($maxFilasFoto, $filasUsadas + 1);
                $colFoto++;
            }

            $fila += $maxFilasFoto + 1;

            if ($i < $controlViaje->surtidos->count() - 1) {
                $fila++;
            }
        }
    }

    // ===================== HOJA 4: SALDO FINAL =====================

    private function hojaSaldoFinal(Spreadsheet $spreadsheet, RelacionViatico $relacionViatico): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('4. SALDO FINAL');
        $estilos = $this->estilos();

        foreach (['A', 'B', 'C', 'D'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(24);
        }

        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'COMPROBANTE DE SALDO DESPUÉS DEL VIAJE');
        $sheet->getStyle('A1')->applyFromArray($estilos['titulo']);
        $this->aplicarBordesFinos($sheet, 'A1:D1');
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->setCellValue('A3', 'SOLICITUD:');
        $sheet->setCellValue('B3', strtoupper($relacionViatico->solicitud->codigo));
        $sheet->setCellValue('C3', 'NÚMERO DE TARJETA:');
        $sheet->setCellValue('D3', strtoupper($relacionViatico->solicitud->numero_tarjeta ?? 'N/A'));
        $this->aplicarBordesFinos($sheet, 'A3:D3');

        $this->insertarImagen($sheet, $relacionViatico->foto_saldo_final, 'A5');
    }
}