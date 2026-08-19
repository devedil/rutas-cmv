<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relacion_viaticos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_viatico_id')
                ->unique() // relación 1:1
                ->constrained('solicitud_viaticos')
                ->cascadeOnDelete();

            $table->date('fecha_rendicion')->nullable();

            // Variables de gasto (rendido/gastado real)
            $table->decimal('comida_gastado', 10, 2)->default(0);
            $table->decimal('peaje_gastado', 10, 2)->default(0);
            $table->decimal('caletero_gastado', 10, 2)->default(0);
            $table->decimal('otros_gastado', 10, 2)->default(0);
            $table->decimal('comis_transf_gastado', 10, 2)->default(0);
            $table->decimal('gasoil_gastado', 10, 2)->default(0);
            $table->decimal('total_gastado', 10, 2)->default(0);

            $table->decimal('saldo', 10, 2)->default(0); // solicitado - gastado
            $table->enum('saldo_a_favor_de', ['empresa', 'chofer', 'ninguno'])->default('ninguno');

            $table->enum('estatus', ['pendiente_revision', 'aprobada', 'rechazada'])->default('pendiente_revision');
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_at')->nullable();
            $table->text('observaciones')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relacion_viaticos');
    }
};