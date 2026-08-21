<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TasaCambio extends Model
{
    protected $table = 'tasas_cambio';

    protected $fillable = ['fecha', 'tasa', 'fuente'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tasa' => 'decimal:4',
        ];
    }
}