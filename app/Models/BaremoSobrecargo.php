<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoSobrecargo extends Model
{
    use HasFactory;

    protected $table = 'baremo_sobrecargos';

    protected $fillable = [
        'solicitud_viatico_id',
        'tipo_baremo',
        'monto',
        'motivo',
        'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
        ];
    }

    public function solicitudViatico()
    {
        return $this->belongsTo(SolicitudViatico::class);
    }

    public function creadoPor()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}