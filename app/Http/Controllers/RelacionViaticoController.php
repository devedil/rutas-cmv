<?php

namespace App\Http\Controllers;

use App\Models\RelacionViatico;
use App\Models\RelacionViaticoGasto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Services\TasaCambioService;
use Illuminate\Support\Facades\DB;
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
            'tipo_gasto' => ['required', 'in:comida,peaje,combustible,comision_transferencia,otros'],
            'fecha_gasto' => ['required', 'date'],
            'monto_bs' => ['required', 'numeric', 'gt:0'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $relacionViatico) {
            $fechaGasto = Carbon::parse($validated['fecha_gasto']);
            $tasaInfo = $this->tasaCambioService->obtenerTasaDelDia($fechaGasto);

            $relacionViatico->gastos()->create([
                'tipo_gasto' => $validated['tipo_gasto'],
                'fecha_gasto' => $validated['fecha_gasto'],
                'monto_bs' => $validated['monto_bs'],
                'tasa_cambio' => $tasaInfo['tasa'],
                'monto_usd' => $tasaInfo['tasa'] > 0 ? round($validated['monto_bs'] / $tasaInfo['tasa'], 2) : 0,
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

    public function descargarPdf(RelacionViatico $relacionViatico)
    {
        $relacionViatico->load([
            'solicitud.chofer',
            'solicitud.vehiculo',
            'solicitud.ruta',
            'gastos' => fn ($q) => $q->orderBy('fecha_gasto'),
        ]);

        $pdf = Pdf::loadView('reportes.relacion-viatico', [
            'relacion' => $relacionViatico,
            'comparativo' => $this->comparativoPorCategoria($relacionViatico),
        ])->setPaper('letter', 'portrait');

        return $pdf->download("rendicion-viaticos-{$relacionViatico->solicitud->codigo}.pdf");
    }

    /**
     * Recalcula el total gastado y el saldo restante en base a los gastos
     * individuales registrados, comparándolos contra el dinero disponible
     * en la tarjeta (saldo inicial + recargos) de la solicitud.
     */
    private function recalcularTotales(RelacionViatico $relacionViatico): void
    {
        $relacionViatico->loadMissing('solicitud');

        // El total gastado y saldo restante se calculan en USD (moneda base de comparación
        // con lo precargado en la solicitud), sumando el equivalente en USD de cada gasto.
        $totalGastadoUsd = $relacionViatico->gastos()->sum('monto_usd');
        $dineroDisponibleUsd = $relacionViatico->solicitud->saldo_tarjeta + $relacionViatico->solicitud->recargos_tarjeta;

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

        // Agrupamos por tipo usando el monto en USD ya calculado por gasto
        $gastadoPorTipo = $relacionViatico->gastos
            ->groupBy('tipo_gasto')
            ->map(fn ($grupo) => (float) $grupo->sum('monto_usd'));

        $categorias = [
            'peaje' => (float) $solicitud->monto_peaje_precargado,
            'comida' => (float) $solicitud->monto_comida_precargado,
            'combustible' => (float) $solicitud->monto_combustible_precargado,
        ];

        $comparativo = [];
        foreach ($categorias as $tipo => $precargado) {
            $gastado = (float) ($gastadoPorTipo[$tipo] ?? 0);
            $comparativo[$tipo] = [
                'precargado' => round($precargado, 2),
                'gastado' => round($gastado, 2),
                'diferencia' => round($precargado - $gastado, 2),
            ];
        }

        foreach (['comision_transferencia', 'otros'] as $tipo) {
            $comparativo[$tipo] = [
                'precargado' => null,
                'gastado' => round((float) ($gastadoPorTipo[$tipo] ?? 0), 2),
                'diferencia' => null,
            ];
        }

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

}