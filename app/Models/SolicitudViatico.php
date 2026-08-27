<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudViatico extends Model
{
    use HasFactory;

    protected $table = 'solicitud_viaticos';

    protected $fillable = [
        'codigo',
        'chofer_id',
        'vehiculo_id',
        'ruta_id',
        'fecha_solicitud',
        'fecha_salida',
        'fecha_retorno_estimado',
        'dias_viaje',
        'litros_disponibles',
        'numero_tarjeta',
        'foto_comprobante',
        'detalle_comidas',        // <-- RENOMBRADO (antes comidas_descontadas)
        'saldo_tarjeta_bs',
        'saldo_tarjeta_usd',
        'recargos_tarjeta_bs',
        'recargos_tarjeta_usd',
        'monto_peaje_precargado',
        'monto_caletero_precargado',        // <-- AGREGAR
        'monto_otros_precargado',  
        
        'monto_comida_precargado',
        'monto_combustible_precargado',
        'monto_total_precargado',
        'tasa_cambio_solicitud',
        'tasa_oficial_dia',
        'ajuste_tasa_manual',
        'monto_a_depositar',
        'estatus',
        'aprobado_por',
        'aprobado_at',
        'observaciones',
        'tasa_cambio_solicitud',
        'numero_expediente',
        'monto_peaje_precargado_bs',
        'monto_comida_precargado_bs',
        'monto_combustible_precargado_bs',
        'monto_caletero_precargado_bs',     // <-- AGREGAR
        'monto_otros_precargado_bs',        // <-- AGREGAR
        'monto_otros_precargado',
        'monto_total_precargado_bs',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'date',
            'fecha_salida' => 'date',
            'fecha_retorno_estimado' => 'date',
            'aprobado_at' => 'datetime',
            'dias_viaje' => 'integer',
            'litros_disponibles' => 'decimal:2',
             'saldo_tarjeta_bs' => 'decimal:2',
             'saldo_tarjeta_usd' => 'decimal:2',
             'recargos_tarjeta_bs' => 'decimal:2',
             'recargos_tarjeta_usd' => 'decimal:2',
            'monto_peaje_precargado' => 'decimal:2',
            'monto_comida_precargado' => 'decimal:2',
            'monto_combustible_precargado' => 'decimal:2',
            'monto_total_precargado' => 'decimal:2',
            'monto_a_depositar' => 'decimal:2',
            'detalle_comidas' => 'array',
            'tasa_oficial_dia' => 'decimal:4',
            'ajuste_tasa_manual' => 'decimal:4',
            'tasa_cambio_solicitud' => 'decimal:4',
            'monto_peaje_precargado_bs' => 'decimal:2',
            'monto_comida_precargado_bs' => 'decimal:2',
            'monto_combustible_precargado_bs' => 'decimal:2',
           // 'monto_total_precargado_bs' => 'decimal:2',
            'monto_caletero_precargado' => 'decimal:2',
            'monto_otros_precargado' => 'decimal:2',
            'monto_caletero_precargado_bs' => 'decimal:2',
            'monto_otros_precargado_bs' => 'decimal:2',
        ];
    }

    public function chofer()
    {
        return $this->belongsTo(Chofer::class);
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function ruta()
    {
        return $this->belongsTo(Ruta::class);
    }

    public function aprobadoPor()
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }

    public function relacionViatico()
    {
        return $this->hasOne(RelacionViatico::class);
    }

    public function controlViaje()
    {
        return $this->hasOne(ControlViaje::class);
    }

    public function sobrecargos()
    {
        return $this->hasMany(BaremoSobrecargo::class);
    }
}