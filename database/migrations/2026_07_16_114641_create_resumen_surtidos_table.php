<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumen_surtidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('control_viaje_id')->constrained('control_viajes')->cascadeOnDelete();

            $table->timestamp('fecha_surtido');
            $table->decimal('kilometraje_actual', 10, 2);
            $table->decimal('medida_antes', 10, 2);
            $table->decimal('medida_despues', 10, 2);
            $table->decimal('lts_surtidos', 10, 2);

            // Evidencias (solo rutas, los archivos van a Storage)
            $table->string('foto_kilometraje')->nullable();
            $table->string('foto_flotador_antes')->nullable();
            $table->string('foto_flotador_despues')->nullable();
            $table->string('foto_ticket')->nullable();
            $table->string('foto_surtidor')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumen_surtidos');
    }
};