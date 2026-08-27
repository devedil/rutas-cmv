<?php

namespace App\Http\Controllers;

use App\Models\ControlViaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ControlViajeController extends Controller
{
    // Umbral de % de variación a partir del cual se marca anomalía
    private const UMBRAL_ANOMALIA = 15.0;

    public function index(Request $request)
    {
         $query = ControlViaje::with(['vehiculo', 'chofer', 'ruta', 'relacionViatico.solicitud']);
         
        if ($request->filled('vehiculo_id')) {
            $query->where('vehiculo_id', $request->vehiculo_id);
        }

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        return response()->json($query->latest('fecha_inicio')->paginate(20));
    }

        public function store(Request $request)
    {
        $validated = $request->validate([
            'vehiculo_id' => ['required', 'exists:vehiculos,id'],
            'chofer_id' => ['required', 'exists:choferes,id'],
            'ruta_id' => ['nullable', 'exists:rutas,id'],
            'solicitud_viatico_id' => ['nullable', 'exists:solicitud_viaticos,id'],
            'relacion_viatico_id' => ['required', 'exists:relacion_viaticos,id'], // OBLIGATORIO
            'fecha_inicio' => ['required', 'date'],
            'km_inicial' => ['required', 'numeric', 'min:0'],
            'lts_inicial' => ['required', 'numeric', 'min:0'],
            'medida_inicial' => ['nullable', 'numeric'],
        ]);

        // Opcional: verificar que la relación no tenga ya un viaje
        $yaTieneViaje = ControlViaje::where('relacion_viatico_id', $validated['relacion_viatico_id'])->exists();
        abort_if($yaTieneViaje, 422, 'La relación seleccionada ya tiene un viaje vinculado.');

        $viaje = ControlViaje::create([
            ...$validated,
            'estatus' => 'en_curso',
        ]);

        return response()->json($viaje->load(['vehiculo', 'chofer', 'relacionViatico']), 201);
    }


    public function show(ControlViaje $controlViaje)
    {
        return response()->json(
            $controlViaje->load(['vehiculo', 'chofer', 'ruta', 'surtidos', 'relacionViatico'])
        );
    }

    public function finalizar(Request $request, ControlViaje $controlViaje)
    {
        $validated = $request->validate([
            'fecha_fin' => ['required', 'date', 'after:' . $controlViaje->fecha_inicio],
            // Cambia 'gt:km_inicial' por esto:
            'km_final' => ['required', 'numeric', 'gt:' . $controlViaje->km_inicial],
            'lts_final' => ['required', 'numeric', 'min:0'],
            'medida_final' => ['nullable', 'numeric'],
            'reserva' => ['nullable', 'numeric', 'min:0'],
        ]);

        $viaje = DB::transaction(function () use ($controlViaje, $validated) {
            $totalSurtido = $controlViaje->surtidos()->sum('lts_surtidos');

            $kmRecorrido = $validated['km_final'] - $controlViaje->km_inicial;
            $ltsConsumidos = ($controlViaje->lts_inicial + $totalSurtido) - $validated['lts_final'];

            $promedioConsumo = $ltsConsumidos > 0
                ? round($kmRecorrido / $ltsConsumidos, 3)
                : 0;

            $promedioCacheado = $controlViaje->vehiculo->promedio_consumo_cache;

            $margenDiferencia = null;
            $estatus = 'finalizado';

            if ($promedioCacheado && $promedioCacheado > 0) {
                $margenDiferencia = round((($promedioConsumo - $promedioCacheado) / $promedioCacheado) * 100, 2);

                if (abs($margenDiferencia) >= self::UMBRAL_ANOMALIA) {
                    $estatus = 'anomalia_detectada';
                }
            }

            $controlViaje->update([
                ...$validated,
                'total_surtido' => $totalSurtido,
                'km_recorrido' => $kmRecorrido,
                'lts_consumidos' => $ltsConsumidos,
                'promedio_consumo' => $promedioConsumo,
                'margen_diferencia' => $margenDiferencia,
                'estatus' => $estatus,
            ]);

            // Actualiza el cache de promedio del vehículo con este viaje recién cerrado
            $controlViaje->vehiculo->actualizarPromedioConsumo();

            return $controlViaje;
        });

        return response()->json($viaje->fresh(['vehiculo', 'chofer', 'surtidos']));
    }
}