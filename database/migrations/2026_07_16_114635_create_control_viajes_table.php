<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('control_viajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
            $table->foreignId('chofer_id')->constrained('choferes')->restrictOnDelete();
            $table->foreignId('ruta_id')->nullable()->constrained('rutas')->nullOnDelete();
            $table->foreignId('solicitud_viatico_id')->nullable()->constrained('solicitud_viaticos')->nullOnDelete();

            $table->timestamp('fecha_inicio');
            $table->timestamp('fecha_fin')->nullable();

            $table->decimal('km_inicial', 10, 2);
            $table->decimal('km_final', 10, 2)->nullable();
            $table->decimal('lts_inicial', 10, 2);
            $table->decimal('lts_final', 10, 2)->nullable();
            $table->decimal('medida_inicial', 10, 2)->nullable(); // medida flotador
            $table->decimal('medida_final', 10, 2)->nullable();
            $table->decimal('reserva', 10, 2)->nullable();

            // Calculados por backend al finalizar
            $table->decimal('total_surtido', 10, 2)->default(0);
            $table->decimal('km_recorrido', 10, 2)->nullable();
            $table->decimal('lts_consumidos', 10, 2)->nullable();
            $table->decimal('promedio_consumo', 8, 3)->nullable(); // KM/L
            $table->decimal('margen_diferencia', 6, 2)->nullable(); // % vs promedio cacheado del vehiculo

            $table->enum('estatus', ['en_curso', 'finalizado', 'anomalia_detectada'])->default('en_curso');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('control_viajes');
    }
};