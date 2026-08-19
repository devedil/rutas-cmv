<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoCombustible extends Model
{
    use HasFactory;

    protected $table = 'baremos_combustible';

    protected $fillable = [
        'nombre',        // ej. "Diesel", "Gasolina 95"
        'precio_litro',
        'activo',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}