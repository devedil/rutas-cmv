<?php

namespace App\Http\Controllers;

use App\Models\BaremoComida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaremoComidaController extends Controller
{
    public function index(Request $request)
    {
        $query = BaremoComida::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['nullable', 'string'],
            'monto_desayuno' => ['required', 'numeric', 'min:0'],
            'monto_almuerzo' => ['required', 'numeric', 'min:0'],
            'monto_cena' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $validated['total_pagar'] = $validated['monto_desayuno']
            + $validated['monto_almuerzo']
            + $validated['monto_cena'];

        $baremo = DB::transaction(function () use ($validated) {
            $activo = $validated['activo'] ?? true;

            if ($activo) {
                // Solo puede haber un baremo de comida activo en todo el sistema
                BaremoComida::where('activo', true)->update(['activo' => false]);
            }

            return BaremoComida::create($validated);
        });

        return response()->json($baremo, 201);
    }

    public function show(BaremoComida $baremoComida)
    {
        return response()->json($baremoComida);
    }

    public function update(Request $request, BaremoComida $baremoComida)
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'string'],
            'monto_desayuno' => ['sometimes', 'numeric', 'min:0'],
            'monto_almuerzo' => ['sometimes', 'numeric', 'min:0'],
            'monto_cena' => ['sometimes', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $desayuno = $validated['monto_desayuno'] ?? $baremoComida->monto_desayuno;
        $almuerzo = $validated['monto_almuerzo'] ?? $baremoComida->monto_almuerzo;
        $cena = $validated['monto_cena'] ?? $baremoComida->monto_cena;
        $validated['total_pagar'] = $desayuno + $almuerzo + $cena;

        DB::transaction(function () use ($validated, $baremoComida) {
            $seActiva = array_key_exists('activo', $validated) ? $validated['activo'] : $baremoComida->activo;

            if ($seActiva) {
                BaremoComida::where('id', '!=', $baremoComida->id)
                    ->where('activo', true)
                    ->update(['activo' => false]);
            }

            $baremoComida->update($validated);
        });

        return response()->json($baremoComida->fresh());
    }

    public function destroy(BaremoComida $baremoComida)
    {
        $baremoComida->delete();
        return response()->json(null, 204);
    }
}