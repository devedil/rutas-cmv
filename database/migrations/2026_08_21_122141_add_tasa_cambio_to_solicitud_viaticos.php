<?php
// database/migrations/xxxx_xx_xx_add_tasa_cambio_to_solicitud_viaticos.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->decimal('tasa_cambio_solicitud', 12, 4)->nullable()->after('monto_a_depositar');
            $table->decimal('monto_peaje_precargado_bs', 12, 2)->nullable()->after('tasa_cambio_solicitud');
            $table->decimal('monto_comida_precargado_bs', 12, 2)->nullable()->after('monto_peaje_precargado_bs');
            $table->decimal('monto_combustible_precargado_bs', 12, 2)->nullable()->after('monto_comida_precargado_bs');
            $table->decimal('monto_total_precargado_bs', 12, 2)->nullable()->after('monto_combustible_precargado_bs');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->dropColumn([
                'tasa_cambio_solicitud',
                'monto_peaje_precargado_bs',
                'monto_comida_precargado_bs',
                'monto_combustible_precargado_bs',
                'monto_total_precargado_bs',
            ]);
        });
    }
};