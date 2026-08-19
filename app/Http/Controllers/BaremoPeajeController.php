<?php

namespace App\Http\Controllers;

use App\Models\BaremoPeaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaremoPeajeController extends Controller
{
    public function index(Request $request)
    {
        $query = BaremoPeaje::with('vehiculo');

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string'],
            'vehiculo_id' => ['required', 'exists:vehiculos,id'],
            'costo_peaje' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $baremo = DB::transaction(function () use ($validated) {
            $activo = $validated['activo'] ?? true;

            if ($activo) {
                // Solo puede haber un baremo de peaje activo por vehículo
                BaremoPeaje::where('vehiculo_id', $validated['vehiculo_id'])
                    ->where('activo', true)
                    ->update(['activo' => false]);
            }

            return BaremoPeaje::create($validated);
        });

        return response()->json($baremo->load('vehiculo'), 201);
    }

    public function show(BaremoPeaje $baremoPeaje)
    {
        return response()->json($baremoPeaje->load('vehiculo'));
    }

    public function update(Request $request, BaremoPeaje $baremoPeaje)
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'string'],
            'vehiculo_id' => ['sometimes', 'exists:vehiculos,id'],
            'costo_peaje' => ['sometimes', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $baremoPeaje) {
            $vehiculoId = $validated['vehiculo_id'] ?? $baremoPeaje->vehiculo_id;
            $seActiva = array_key_exists('activo', $validated) ? $validated['activo'] : $baremoPeaje->activo;

            if ($seActiva) {
                BaremoPeaje::where('vehiculo_id', $vehiculoId)
                    ->where('id', '!=', $baremoPeaje->id)
                    ->where('activo', true)
                    ->update(['activo' => false]);
            }

            $baremoPeaje->update($validated);
        });

        return response()->json($baremoPeaje->fresh()->load('vehiculo'));
    }

    public function destroy(BaremoPeaje $baremoPeaje)
    {
        $baremoPeaje->delete();
        return response()->json(null, 204);
    }
}