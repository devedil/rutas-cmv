<?php
// database/migrations/xxxx_xx_xx_add_moneda_fields_to_relacion_viatico_gastos.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relacion_viatico_gastos', function (Blueprint $table) {
            $table->renameColumn('monto', 'monto_bs');
        });

        Schema::table('relacion_viatico_gastos', function (Blueprint $table) {
            $table->decimal('tasa_cambio', 12, 4)->nullable()->after('monto_bs');
            $table->decimal('monto_usd', 12, 2)->nullable()->after('tasa_cambio');
        });
    }

    public function down(): void
    {
        Schema::table('relacion_viatico_gastos', function (Blueprint $table) {
            $table->dropColumn(['tasa_cambio', 'monto_usd']);
            $table->renameColumn('monto_bs', 'monto');
        });
    }
};