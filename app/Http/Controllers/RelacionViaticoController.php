<?php

namespace App\Http\Controllers;

use App\Models\RelacionViatico;
use App\Models\SolicitudViatico;
use Illuminate\Http\Request;

class RelacionViaticoController extends Controller
{
    public function index(Request $request)
    {
        $query = RelacionViatico::with('solicitud');

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'solicitud_viatico_id' => ['required', 'exists:solicitud_viaticos,id', 'unique:relacion_viaticos,solicitud_viatico_id'],
            'fecha_rendicion' => ['required', 'date'],
            'comida_gastado' => ['required', 'numeric', 'min:0'],
            'peaje_gastado' => ['required', 'numeric', 'min:0'],
            'caletero_gastado' => ['required', 'numeric', 'min:0'],
            'otros_gastado' => ['required', 'numeric', 'min:0'],
            'comis_transf_gastado' => ['required', 'numeric', 'min:0'],
            'gasoil_gastado' => ['required', 'numeric', 'min:0'],
        ]);

        $solicitud = SolicitudViatico::findOrFail($validated['solicitud_viatico_id']);

        $relacion = RelacionViatico::create([
            ...$validated,
            ...$this->calcularTotales($validated, $solicitud),
            'estatus' => 'pendiente_revision',
        ]);

        return response()->json($relacion->load('solicitud'), 201);
    }

    public function show(RelacionViatico $relacionViatico)
    {
        return response()->json($relacionViatico->load('solicitud.chofer', 'solicitud.vehiculo'));
    }

    public function update(Request $request, RelacionViatico $relacionViatico)
    {
        $validated = $request->validate([
            'comida_gastado' => ['sometimes', 'numeric', 'min:0'],
            'peaje_gastado' => ['sometimes', 'numeric', 'min:0'],
            'caletero_gastado' => ['sometimes', 'numeric', 'min:0'],
            'otros_gastado' => ['sometimes', 'numeric', 'min:0'],
            'comis_transf_gastado' => ['sometimes', 'numeric', 'min:0'],
            'gasoil_gastado' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $datosCompletos = array_merge($relacionViatico->only([
            'comida_gastado', 'peaje_gastado', 'caletero_gastado',
            'otros_gastado', 'comis_transf_gastado', 'gasoil_gastado',
        ]), $validated);

        $relacionViatico->update([
            ...$validated,
            ...$this->calcularTotales($datosCompletos, $relacionViatico->solicitud),
        ]);

        return response()->json($relacionViatico->load('solicitud'));
    }

    public function revisar(Request $request, RelacionViatico $relacionViatico)
    {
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

        return response()->json($relacionViatico->load('revisadoPor'));
    }

    private function calcularTotales(array $datos, SolicitudViatico $solicitud): array
    {
        $totalGastado = $datos['comida_gastado'] 
            + $datos['peaje_gastado'] 
            + $datos['caletero_gastado']
            + $datos['otros_gastado'] 
            + $datos['comis_transf_gastado'] 
            + $datos['gasoil_gastado'];

        $dineroDisponible = $solicitud->saldo_tarjeta + $solicitud->recargos_tarjeta;
        $saldoRestante = $dineroDisponible - $totalGastado;

        return [
            'total_gastado' => $totalGastado,
            'saldo_restante' => $saldoRestante,
        ];
    }
}