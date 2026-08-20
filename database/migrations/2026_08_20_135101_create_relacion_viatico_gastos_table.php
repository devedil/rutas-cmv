<?php
// database/migrations/xxxx_xx_xx_create_relacion_viatico_gastos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relacion_viatico_gastos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('relacion_viatico_id')->constrained('relacion_viaticos')->cascadeOnDelete();
            $table->enum('tipo_gasto', ['comida', 'peaje', 'combustible', 'comision_transferencia', 'otros']);
            $table->date('fecha_gasto');
            $table->decimal('monto', 10, 2);
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relacion_viatico_gastos');
    }
};