<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RelacionViaticoGasto extends Model
{
    use HasFactory;

    protected $table = 'relacion_viatico_gastos';

    protected $fillable = [
        'relacion_viatico_id',
        'tipo_gasto',
        'fecha_gasto',
        'monto',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_gasto' => 'date',
            'monto' => 'decimal:2',
        ];
    }

    public function relacion()
    {
        return $this->belongsTo(RelacionViatico::class, 'relacion_viatico_id');
    }
}