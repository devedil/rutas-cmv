<?php
// database/migrations/xxxx_xx_xx_adapt_relacion_viaticos_a_gastos_individuales.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relacion_viaticos', function (Blueprint $table) {
            $table->dropColumn([
                'fecha_rendicion',
                'comida_gastado',
                'peaje_gastado',
                'caletero_gastado',
                'otros_gastado',
                'comis_transf_gastado',
                'gasoil_gastado',
            ]);

            $table->string('foto_saldo_inicial')->nullable()->after('solicitud_viatico_id');
            $table->string('foto_saldo_final')->nullable()->after('foto_saldo_inicial');
        });

        // Ampliamos el enum de estatus para incluir el estado inicial "en_progreso"
        // (se crea automáticamente junto con la solicitud, antes de enviarse a revisión).
        DB::statement("ALTER TABLE relacion_viaticos MODIFY estatus ENUM('en_progreso', 'pendiente_revision', 'aprobada', 'rechazada') NOT NULL DEFAULT 'en_progreso'");
    }

    public function down(): void
    {
        Schema::table('relacion_viaticos', function (Blueprint $table) {
            $table->date('fecha_rendicion')->nullable();
            $table->decimal('comida_gastado', 10, 2)->default(0);
            $table->decimal('peaje_gastado', 10, 2)->default(0);
            $table->decimal('caletero_gastado', 10, 2)->default(0);
            $table->decimal('otros_gastado', 10, 2)->default(0);
            $table->decimal('comis_transf_gastado', 10, 2)->default(0);
            $table->decimal('gasoil_gastado', 10, 2)->default(0);
            $table->dropColumn(['foto_saldo_inicial', 'foto_saldo_final']);
        });

        DB::statement("ALTER TABLE relacion_viaticos MODIFY estatus ENUM('pendiente_revision', 'aprobada', 'rechazada') NOT NULL DEFAULT 'pendiente_revision'");
    }
};