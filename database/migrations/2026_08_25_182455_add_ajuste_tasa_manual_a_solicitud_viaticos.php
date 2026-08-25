<?php
// database/migrations/xxxx_xx_xx_add_ajuste_tasa_manual_a_solicitud_viaticos.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->decimal('tasa_oficial_dia', 12, 4)->nullable()->after('tasa_cambio_solicitud');
            $table->decimal('ajuste_tasa_manual', 12, 4)->default(0)->after('tasa_oficial_dia');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->dropColumn(['tasa_oficial_dia', 'ajuste_tasa_manual']);
        });
    }
};