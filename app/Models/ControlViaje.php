<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ControlViaje extends Model
{
    use HasFactory;

    protected $table = 'control_viajes';

    protected $fillable = [
        'vehiculo_id',
        'chofer_id',
        'ruta_id',
        'solicitud_viatico_id',
        'fecha_inicio',
        'fecha_fin',
        'km_inicial',
        'km_final',
        'lts_inicial',
        'lts_final',
        'medida_inicial',
        'medida_final',
        'reserva',
        'total_surtido',
        'km_recorrido',
        'lts_consumidos',
        'promedio_consumo',
        'margen_diferencia',
        'estatus',
        'relacion_viatico_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
        ];
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function chofer()
    {
        return $this->belongsTo(Chofer::class);
    }

    public function ruta()
    {
        return $this->belongsTo(Ruta::class);
    }

    public function solicitud()
    {
        return $this->belongsTo(SolicitudViatico::class, 'solicitud_viatico_id');
    }

    public function surtidos()
    {
        return $this->hasMany(ResumenSurtido::class);
    }

        public function relacionViatico()
    {
        return $this->belongsTo(RelacionViatico::class);
    }

}