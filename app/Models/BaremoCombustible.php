<?php

namespace App\Models;

use App\Services\TasaCambioService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaremoCombustible extends Model
{
    use HasFactory;

    protected $table = 'baremos_combustible';

    protected $fillable = ['nombre', 'precio_litro', 'activo'];

    protected $appends = ['precio_litro_bs'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function getPrecioLitroBsAttribute(): float
    {
        return app(TasaCambioService::class)->convertirUsdABs((float) $this->precio_litro);
    }
}