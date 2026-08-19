<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baremo_sobrecargos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_viatico_id')->constrained('solicitud_viaticos')->cascadeOnDelete();
            $table->enum('tipo_baremo', ['peaje', 'comida', 'combustible']);
            $table->decimal('monto', 12, 2);
            $table->text('motivo');
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Solo un sobrecargo vigente por tipo de baremo por solicitud
            $table->unique(['solicitud_viatico_id', 'tipo_baremo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baremo_sobrecargos');
    }
};