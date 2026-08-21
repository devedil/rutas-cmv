<?php

namespace App\Services;

use App\Models\TasaCambio;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TasaCambioService
{
    /**
     * Estructura de retorno consistente para que el frontend pueda mostrar
     * el aviso de "tasa no actualizada" cuando aplique.
     */
    public function obtenerTasaDelDia(?Carbon $fecha = null): array
    {
        $fecha = ($fecha ?? now())->startOfDay();
        $esHoy = $fecha->isToday();

        // 1. Ya existe registro guardado para esa fecha exacta
        $registro = TasaCambio::where('fecha', $fecha->toDateString())->first();
        if ($registro) {
            return $this->respuesta($registro->tasa, $registro->fecha, true);
        }

        // 2. Si es HOY y no existe registro, se intenta consultar la API y guardar
        if ($esHoy) {
            $tasaApi = $this->consultarApiExterna();
            if ($tasaApi !== null) {
                $registro = TasaCambio::create([
                    'fecha' => $fecha->toDateString(),
                    'tasa' => $tasaApi,
                    'fuente' => 'dolarapi_bcv',
                ]);
                return $this->respuesta($registro->tasa, $registro->fecha, true);
            }
        }

        // 3. Fallback: usar la última tasa conocida (antes o igual a la fecha solicitada)
        $ultima = TasaCambio::where('fecha', '<=', $fecha->toDateString())
            ->orderByDesc('fecha')
            ->first();

        if ($ultima) {
            return $this->respuesta($ultima->tasa, $ultima->fecha, false);
        }

        // 4. No hay absolutamente ninguna tasa registrada todavía en el sistema
        Log::warning('TasaCambioService: no hay ninguna tasa de cambio registrada en el sistema.');
        return $this->respuesta(0, null, false);
    }

    public function tasaDelDia(?Carbon $fecha = null): float
    {
        return (float) $this->obtenerTasaDelDia($fecha)['tasa'];
    }

    public function convertirUsdABs(float $montoUsd, ?Carbon $fecha = null): float
    {
        return round($montoUsd * $this->tasaDelDia($fecha), 2);
    }

    public function convertirBsAUsd(float $montoBs, ?Carbon $fecha = null): float
    {
        $tasa = $this->tasaDelDia($fecha);
        if ($tasa <= 0) return 0;
        return round($montoBs / $tasa, 2);
    }

    private function consultarApiExterna(): ?float
    {
        try {
            $response = Http::timeout(5)->get('https://ve.dolarapi.com/v1/dolares/oficial');

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['promedio'])) {
                    return (float) $data['promedio'];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('TasaCambioService: fallo al consultar la API de tasa de cambio.', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function respuesta($tasa, $fecha, bool $actualizada): array
    {
        return [
            'tasa' => (float) $tasa,
            'fecha_tasa' => $fecha ? Carbon::parse($fecha)->toDateString() : null,
            'actualizada' => $actualizada, // false = se está usando una tasa antigua (fallback)
        ];
    }
}