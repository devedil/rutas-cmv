<?php

namespace App\Models;

use App\Services\TasaCambioService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoPeaje extends Model
{
    use HasFactory;

    protected $table = 'baremos_peaje';

    protected $fillable = ['nombre', 'vehiculo_id', 'costo_peaje', 'activo'];

    protected $appends = ['costo_peaje_bs'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function getCostoPeajeBsAttribute(): float
    {
        return app(TasaCambioService::class)->convertirUsdABs((float) $this->costo_peaje);
    }
}