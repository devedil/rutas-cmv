<?php
// database/migrations/xxxx_xx_xx_add_numero_peajes_to_rutas.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rutas', function (Blueprint $table) {
            $table->integer('numero_peajes')->default(0)->after('distancia_estimada_km');
        });
    }

    public function down(): void
    {
        Schema::table('rutas', function (Blueprint $table) {
            $table->dropColumn('numero_peajes');
        });
    }
};