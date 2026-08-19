<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoComida extends Model
{
    use HasFactory;

    protected $table = 'baremos_comida';

    protected $fillable = [
        'nombre',
        'monto_desayuno',
        'monto_almuerzo',
        'monto_cena',
        'total_pagar',
        'activo',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}