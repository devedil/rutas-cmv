<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoPeaje extends Model
{
    use HasFactory;

    protected $table = 'baremos_peaje';

    // Catálogo: costo de UN peaje según el vehículo (por sus ejes)
    protected $fillable = [
        'nombre',        // ej. "Peaje estándar"
        'vehiculo_id',   // referencia real al vehículo (ejes definen el monto)
        'costo_peaje',   // ej. 3.00 / 5.00
        'activo',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }
}