<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\SolicitudViatico;

class RelacionViatico extends Model
{
    use HasFactory;

    protected $table = 'relacion_viaticos';

    protected $fillable = [
        'solicitud_viatico_id',
        'foto_saldo_inicial',
        'foto_saldo_final',
        'total_gastado',
        'saldo_restante',
        'estatus',
        'revisado_por',
        'revisado_at',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'revisado_at' => 'datetime',
            'total_gastado' => 'decimal:2',
            'saldo_restante' => 'decimal:2',
        ];
    }

    public function solicitud()
    {
        return $this->belongsTo(SolicitudViatico::class, 'solicitud_viatico_id');
    }

    public function gastos()
    {
        return $this->hasMany(RelacionViaticoGasto::class);
    }

    public function revisadoPor()
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

        public function controlViaje()
    {
        return $this->hasOne(ControlViaje::class);
    }
}