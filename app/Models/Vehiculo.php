<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehiculo extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'placa',
        'marca',
        'modelo',
        'tipo_combustible',
        'capacidad_tanque',
        'promedio_consumo_cache',
        'promedio_actualizado_at',
        'estatus',
    ];

    protected function casts(): array
    {
        return [
            'capacidad_tanque' => 'decimal:2',
            'promedio_consumo_cache' => 'decimal:3',
            'promedio_actualizado_at' => 'datetime',
        ];
    }

    public function controlViajes()
    {
        return $this->hasMany(ControlViaje::class);
    }

    public function solicitudesViaticos()
    {
        return $this->hasMany(SolicitudViatico::class);
    }

    /**
     * Recalcula y cachea el promedio de consumo (KM/L)
     * en base al último viaje finalizado.
     */
    public function actualizarPromedioConsumo(): void
    {
        $ultimoViaje = $this->controlViajes()
            ->where('estatus', 'finalizado')
            ->whereNotNull('promedio_consumo')
            ->latest('fecha_fin')
            ->first();

        if ($ultimoViaje) {
            $this->update([
                'promedio_consumo_cache' => $ultimoViaje->promedio_consumo,
                'promedio_actualizado_at' => now(),
            ]);
        }
    }
}