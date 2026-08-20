<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ruta extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'origen',
        'destino',
        'distancia_estimada_km',
        'puntos_control',
        'estatus',
        'numero_peajes',
    ];

    protected function casts(): array
    {
        return [
            'numero_peajes' => 'integer',
            'distancia_estimada_km' => 'decimal:2',
            'puntos_control' => 'array',
        ];
    }

    public function solicitudesViaticos()
    {
        return $this->hasMany(SolicitudViatico::class);
    }

    public function controlViajes()
    {
        return $this->hasMany(ControlViaje::class);
    }

}