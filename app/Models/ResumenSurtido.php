<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResumenSurtido extends Model
{
    use HasFactory;

    protected $table = 'resumen_surtidos';

    protected $fillable = [
        'control_viaje_id',
        'fecha_surtido',
        'kilometraje_actual',
        'medida_antes',
        'medida_despues',
        'lts_surtidos',
        'foto_kilometraje',
        'foto_flotador_antes',
        'foto_flotador_despues',
        'foto_ticket',
        'foto_surtidor',
    ];

    protected function casts(): array
    {
        return [
            'fecha_surtido' => 'datetime',
        ];
    }

    public function controlViaje()
    {
        return $this->belongsTo(ControlViaje::class);
    }
}