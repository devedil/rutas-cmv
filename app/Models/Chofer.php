<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chofer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'choferes'; 

    protected $fillable = [
        'user_id',
        'nombres',
        'apellidos',
        'documento_identidad',
        'licencia_numero',
        'licencia_vigencia',
        'telefono',
        'estatus',
    ];

    protected function casts(): array
    {
        return [
            'licencia_vigencia' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function solicitudesViaticos()
    {
        return $this->hasMany(SolicitudViatico::class);
    }

    public function controlViajes()
    {
        return $this->hasMany(ControlViaje::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->nombres} {$this->apellidos}";
    }
}