<?php

namespace App\Models;

use App\Services\TasaCambioService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoComida extends Model
{
    use HasFactory;

    protected $table = 'baremos_comida';

    protected $fillable = [
        'nombre', 'monto_desayuno', 'monto_almuerzo', 'monto_cena', 'total_pagar', 'activo',
    ];

    protected $appends = ['monto_desayuno_bs', 'monto_almuerzo_bs', 'monto_cena_bs', 'total_pagar_bs'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function getMontoDesayunoBsAttribute(): float
    {
        return app(TasaCambioService::class)->convertirUsdABs((float) $this->monto_desayuno);
    }

    public function getMontoAlmuerzoBsAttribute(): float
    {
        return app(TasaCambioService::class)->convertirUsdABs((float) $this->monto_almuerzo);
    }

    public function getMontoCenaBsAttribute(): float
    {
        return app(TasaCambioService::class)->convertirUsdABs((float) $this->monto_cena);
    }

    public function getTotalPagarBsAttribute(): float
    {
        return app(TasaCambioService::class)->convertirUsdABs((float) $this->total_pagar);
    }
}