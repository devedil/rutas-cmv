<?php

namespace App\Http\Controllers;

use App\Models\ControlViaje;
use App\Models\ResumenSurtido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ResumenSurtidoController extends Controller
{
    public function index(ControlViaje $controlViaje)
    {
        return response()->json($controlViaje->surtidos);
    }

    public function store(Request $request, ControlViaje $controlViaje)
    {
        $validated = $request->validate([
            'fecha_surtido' => ['required', 'date'],
            'kilometraje_actual' => ['required', 'numeric', 'min:0'],
            'medida_antes' => ['required', 'numeric'],
            'medida_despues' => ['required', 'numeric'],
            'lts_surtidos' => ['required', 'numeric', 'min:0'],
            'foto_kilometraje' => ['nullable', 'image', 'max:5120'],
            'foto_flotador_antes' => ['nullable', 'image', 'max:5120'],
            'foto_flotador_despues' => ['nullable', 'image', 'max:5120'],
            'foto_ticket' => ['nullable', 'image', 'max:5120'],
            'foto_surtidor' => ['nullable', 'image', 'max:5120'],
        ]);

        $rutasEvidencias = [];

        foreach (['foto_kilometraje', 'foto_flotador_antes', 'foto_flotador_despues', 'foto_ticket', 'foto_surtidor'] as $campo) {
            if ($request->hasFile($campo)) {
                $rutasEvidencias[$campo] = $request->file($campo)->store('surtidos', 'public');
            }
        }

        $surtido = $controlViaje->surtidos()->create([
            ...$validated,
            ...$rutasEvidencias,
        ]);

        // Mantiene el total_surtido del viaje sincronizado en tiempo real
        $controlViaje->update([
            'total_surtido' => $controlViaje->surtidos()->sum('lts_surtidos'),
        ]);

        return response()->json($surtido, 201);
    }

    public function show(ResumenSurtido $resumenSurtido)
    {
        return response()->json($resumenSurtido);
    }

    public function destroy(ResumenSurtido $resumenSurtido)
    {
        foreach (['foto_kilometraje', 'foto_flotador_antes', 'foto_flotador_despues', 'foto_ticket', 'foto_surtidor'] as $campo) {
            if ($resumenSurtido->$campo) {
                Storage::disk('public')->delete($resumenSurtido->$campo);
            }
        }

        $viaje = $resumenSurtido->controlViaje;
        $resumenSurtido->delete();

        $viaje->update([
            'total_surtido' => $viaje->surtidos()->sum('lts_surtidos'),
        ]);

        return response()->json(null, 204);
    }
}