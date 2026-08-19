<?php
// database/migrations/xxxx_xx_xx_adapt_solicitud_viaticos_to_baremos_catalogo.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            // Renombramos para reflejar que ahora es un detalle por día (desayuno/almuerzo/cena por fecha),
            // no un simple conteo agregado.
            $table->renameColumn('comidas_descontadas', 'detalle_comidas');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_viaticos', function (Blueprint $table) {
            $table->renameColumn('detalle_comidas', 'comidas_descontadas');
        });
    }
};