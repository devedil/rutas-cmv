<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Baremo Peaje
        // Catálogo constante: costo de UN peaje según el vehículo (ejes)
        Schema::create('baremos_peaje', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->cascadeOnDelete();
            $table->decimal('costo_peaje', 10, 2)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Baremo Comida
        // Catálogo constante: desglose por desayuno / almuerzo / cena
        Schema::create('baremos_comida', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->nullable();
            $table->decimal('monto_desayuno', 10, 2)->default(0);
            $table->decimal('monto_almuerzo', 10, 2)->default(0);
            $table->decimal('monto_cena', 10, 2)->default(0);
            $table->decimal('total_pagar', 10, 2)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 3. Baremo Combustible
        // Catálogo constante: precio por litro, sin ruta ni vehículo
        Schema::create('baremos_combustible', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->nullable();
            $table->decimal('precio_litro', 10, 4);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baremos_combustible');
        Schema::dropIfExists('baremos_comida');
        Schema::dropIfExists('baremos_peaje');
    }
};