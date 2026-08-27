<?php
// database/migrations/xxxx_xx_xx_add_caletero_otros_expediente_a_solicitud_viaticos.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->string('numero_expediente')->nullable()->after('numero_tarjeta');

            $table->decimal('monto_caletero_precargado', 10, 2)->default(0)->after('monto_combustible_precargado');
            $table->decimal('monto_otros_precargado', 10, 2)->default(0)->after('monto_caletero_precargado');

            $table->decimal('monto_caletero_precargado_bs', 12, 2)->default(0)->after('monto_combustible_precargado_bs');
            $table->decimal('monto_otros_precargado_bs', 12, 2)->default(0)->after('monto_caletero_precargado_bs');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->dropColumn([
                'numero_expediente',
                'monto_caletero_precargado',
                'monto_otros_precargado',
                'monto_caletero_precargado_bs',
                'monto_otros_precargado_bs',
            ]);
        });
    }
};