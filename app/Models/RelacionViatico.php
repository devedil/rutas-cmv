<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RelacionViatico extends Model
{
    use HasFactory;

    protected $table = 'relacion_viaticos';

    protected $fillable = [
        'solicitud_viatico_id',
        'fecha_rendicion',
        'comida_gastado',
        'peaje_gastado',
        'caletero_gastado',
        'otros_gastado',
        'comis_transf_gastado',
        'gasoil_gastado',
        'total_gastado',
        'saldo_restante', // NUEVO (Reemplaza a saldo y saldo_a_favor_de)
        'estatus',
        'revisado_por',
        'revisado_at',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_rendicion' => 'date',
            'revisado_at' => 'datetime',
            'total_gastado' => 'decimal:2',
            'saldo_restante' => 'decimal:2', // Caseteo para asegurar los decimales
        ];
    }

    public function solicitud()
    {
        return $this->belongsTo(SolicitudViatico::class, 'solicitud_viatico_id');
    }

    public function revisadoPor()
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}