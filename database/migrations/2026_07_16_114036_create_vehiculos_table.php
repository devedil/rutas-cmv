<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->string('placa')->unique();
            $table->string('marca');
            $table->string('modelo');
            $table->string('tipo_combustible'); // gasolina, diesel, gas
            $table->decimal('capacidad_tanque', 8, 2); // litros
            $table->decimal('promedio_consumo_cache', 8, 3)->nullable(); // KM/L cacheado
            $table->timestamp('promedio_actualizado_at')->nullable();
            $table->enum('estatus', ['activo', 'mantenimiento', 'inactivo'])->default('activo');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculos');
    }
};