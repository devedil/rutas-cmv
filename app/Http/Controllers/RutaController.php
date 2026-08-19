<?php

namespace App\Http\Controllers;

use App\Models\Ruta;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class RutaController extends Controller
{
    public function index(Request $request)
    {
        $query = Ruta::query();

        if ($request->filled('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string'],
            'origen' => ['required', 'string'],
            'destino' => ['required', 'string'],
            'distancia_estimada_km' => ['nullable', 'numeric', 'min:0'],
            'puntos_control' => ['nullable', 'array'],
            'estatus' => ['sometimes', 'in:activa,inactiva'],
        ]);

        $ruta = Ruta::create($validated);

        return response()->json($ruta, 201);
    }

    public function show(Ruta $ruta)
    {
        $ruta->load([
            'solicitudesViaticos' => fn ($q) => $q->with(['chofer', 'vehiculo'])->latest('fecha_solicitud'),
            'controlViajes' => fn ($q) => $q->with(['chofer', 'vehiculo'])->latest('fecha_inicio'),
            'baremoPeaje' => fn ($q) => $q->where('activo', true),
            'baremoCombustible' => fn ($q) => $q->where('activo', true),
        ]);

        return response()->json($ruta);
    }

    public function update(Request $request, Ruta $ruta)
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'string'],
            'origen' => ['sometimes', 'string'],
            'destino' => ['sometimes', 'string'],
            'distancia_estimada_km' => ['nullable', 'numeric', 'min:0'],
            'puntos_control' => ['nullable', 'array'],
            'estatus' => ['sometimes', 'in:activa,inactiva'],
        ]);

        $ruta->update($validated);

        return response()->json($ruta);
    }

    public function destroy(Ruta $ruta)
    {
        $ruta->delete();

        return response()->json(null, 204);
    }

    public function reportePdf(Ruta $ruta)
    {
        $ruta->load([
            'solicitudesViaticos' => fn ($q) => $q->with(['chofer', 'vehiculo', 'relacionViatico'])->latest('fecha_solicitud'),
            'controlViajes' => fn ($q) => $q->with(['chofer', 'vehiculo'])->latest('fecha_inicio'),
            'baremoPeaje' => fn ($q) => $q->where('activo', true),
            'baremoCombustible' => fn ($q) => $q->where('activo', true),
        ]);

        $pdf = Pdf::loadView('reportes.ruta', ['ruta' => $ruta])
            ->setPaper('letter', 'portrait');

        return $pdf->download("reporte-ruta-{$ruta->id}.pdf");
    }
}