<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitud_viaticos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique(); // REQ-2026-001
            $table->foreignId('chofer_id')->constrained('choferes')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
            $table->foreignId('ruta_id')->nullable()->constrained('rutas')->nullOnDelete();
            $table->date('fecha_solicitud');
            $table->date('fecha_salida');
            $table->date('fecha_retorno_estimado')->nullable();

            // Días de viaje y control de tarjeta
            $table->integer('dias_viaje')->default(1);
            $table->decimal('saldo_tarjeta', 10, 2)->default(0);
            $table->decimal('recargos_tarjeta', 10, 2)->default(0);
            
            // NUEVOS CAMPOS: Tarjeta, Comprobante y Comidas Descontadas
            $table->string('numero_tarjeta')->nullable()->comment('Texto abierto temporal para el número de tarjeta');
            $table->string('foto_comprobante')->nullable()->comment('Ruta en el Storage para la foto del comprobante');
            $table->json('comidas_descontadas')->nullable()->comment('Registro (desayunos, almuerzos, cenas) descontados del cálculo');
            
            // Combustible
            $table->decimal('litros_disponibles', 10, 2)->default(0);

            // Cálculos de Baremos
            $table->decimal('monto_peaje_precargado', 10, 2)->default(0);
            $table->decimal('monto_comida_precargado', 10, 2)->default(0);
            $table->decimal('monto_combustible_precargado', 10, 2)->default(0);
            $table->decimal('monto_total_precargado', 10, 2)->default(0);

            // Monto final
            $table->decimal('monto_a_depositar', 10, 2)->default(0);

            // Control de Estatus y Auditoría
            $table->enum('estatus', ['pendiente', 'aprobada', 'rechazada', 'cerrada'])->default('pendiente');
            $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprobado_at')->nullable();
            $table->text('observaciones')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitud_viaticos');
    }
};