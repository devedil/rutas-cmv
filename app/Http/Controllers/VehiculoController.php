<?php

namespace App\Http\Controllers;

use App\Models\Vehiculo;
use Illuminate\Http\Request;

class VehiculoController extends Controller
{
    public function index(Request $request)
    {
        $query = Vehiculo::query();

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'placa' => ['required', 'string', 'unique:vehiculos,placa'],
            'marca' => ['required', 'string'],
            'modelo' => ['required', 'string'],
            'tipo_combustible' => ['required', 'string'],
            'capacidad_tanque' => ['required', 'numeric', 'min:0'],
            'estatus' => ['sometimes', 'in:activo,mantenimiento,inactivo'],
        ]);

        $vehiculo = Vehiculo::create($validated);

        return response()->json($vehiculo, 201);
    }

    public function show(Vehiculo $vehiculo)
    {
        return response()->json($vehiculo->load(['controlViajes' => function ($q) {
            $q->latest('fecha_inicio')->limit(5);
        }]));
    }

    public function update(Request $request, Vehiculo $vehiculo)
    {
        $validated = $request->validate([
            'placa' => ['sometimes', 'string', 'unique:vehiculos,placa,' . $vehiculo->id],
            'marca' => ['sometimes', 'string'],
            'modelo' => ['sometimes', 'string'],
            'tipo_combustible' => ['sometimes', 'string'],
            'capacidad_tanque' => ['sometimes', 'numeric', 'min:0'],
            'estatus' => ['sometimes', 'in:activo,mantenimiento,inactivo'],
        ]);

        $vehiculo->update($validated);

        return response()->json($vehiculo);
    }

    public function destroy(Vehiculo $vehiculo)
    {
        $vehiculo->delete(); // soft delete

        return response()->json(null, 204);
    }
}