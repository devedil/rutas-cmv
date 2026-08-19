<?php

namespace App\Http\Controllers;

use App\Models\BaremoCombustible;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaremoCombustibleController extends Controller
{
    public function index(Request $request)
    {
        $query = BaremoCombustible::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['nullable', 'string'],
            'precio_litro' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $baremo = DB::transaction(function () use ($validated) {
            $activo = $validated['activo'] ?? true;

            if ($activo) {
                BaremoCombustible::where('activo', true)->update(['activo' => false]);
            }

            return BaremoCombustible::create($validated);
        });

        return response()->json($baremo, 201);
    }

    public function show(BaremoCombustible $baremoCombustible)
    {
        return response()->json($baremoCombustible);
    }

    public function update(Request $request, BaremoCombustible $baremoCombustible)
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'string'],
            'precio_litro' => ['sometimes', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $baremoCombustible) {
            $seActiva = array_key_exists('activo', $validated) ? $validated['activo'] : $baremoCombustible->activo;

            if ($seActiva) {
                BaremoCombustible::where('id', '!=', $baremoCombustible->id)
                    ->where('activo', true)
                    ->update(['activo' => false]);
            }

            $baremoCombustible->update($validated);
        });

        return response()->json($baremoCombustible->fresh());
    }

    public function destroy(BaremoCombustible $baremoCombustible)
    {
        $baremoCombustible->delete();
        return response()->json(null, 204);
    }
}