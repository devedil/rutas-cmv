<?php

namespace App\Http\Controllers;

use App\Models\Chofer;
use Illuminate\Http\Request;

class ChoferController extends Controller
{
    public function index(Request $request)
    {
        $query = Chofer::query();

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('nombres', 'like', "%{$buscar}%")
                  ->orWhere('apellidos', 'like', "%{$buscar}%")
                  ->orWhere('documento_identidad', 'like', "%{$buscar}%");
            });
        }

        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'nombres' => ['required', 'string'],
            'apellidos' => ['required', 'string'],
            'documento_identidad' => ['required', 'string', 'unique:choferes,documento_identidad'],
            'licencia_numero' => ['required', 'string'],
            'licencia_vigencia' => ['required', 'date'],
            'telefono' => ['nullable', 'string'],
            'estatus' => ['sometimes', 'in:activo,suspendido,inactivo'],
        ]);

        $chofer = Chofer::create($validated);

        return response()->json($chofer, 201);
    }

    public function show(Chofer $chofer)
    {
        return response()->json($chofer->load('user'));
    }

    public function update(Request $request, Chofer $chofer)
    {
        $validated = $request->validate([
            'nombres' => ['sometimes', 'string'],
            'apellidos' => ['sometimes', 'string'],
            'documento_identidad' => ['sometimes', 'string', 'unique:choferes,documento_identidad,' . $chofer->id],
            'licencia_numero' => ['sometimes', 'string'],
            'licencia_vigencia' => ['sometimes', 'date'],
            'telefono' => ['nullable', 'string'],
            'estatus' => ['sometimes', 'in:activo,suspendido,inactivo'],
        ]);

        $chofer->update($validated);

        return response()->json($chofer);
    }

    public function destroy(Chofer $chofer)
    {
        $chofer->delete();

        return response()->json(null, 204);
    }
}