<?php
// database/migrations/xxxx_xx_xx_convertir_saldo_tarjeta_a_bs.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->renameColumn('saldo_tarjeta', 'saldo_tarjeta_bs');
            $table->renameColumn('recargos_tarjeta', 'recargos_tarjeta_bs');
        });

        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->decimal('saldo_tarjeta_usd', 12, 2)->nullable()->after('saldo_tarjeta_bs');
            $table->decimal('recargos_tarjeta_usd', 12, 2)->default(0)->after('recargos_tarjeta_bs');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->dropColumn(['saldo_tarjeta_usd', 'recargos_tarjeta_usd']);
        });

        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->renameColumn('saldo_tarjeta_bs', 'saldo_tarjeta');
            $table->renameColumn('recargos_tarjeta_bs', 'recargos_tarjeta');
        });
    }
};