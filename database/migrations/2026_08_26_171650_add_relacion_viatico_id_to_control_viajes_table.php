<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('control_viajes', function (Blueprint $table) {
            $table->foreignId('relacion_viatico_id')
                  ->nullable()
                  ->after('solicitud_viatico_id')
                  ->constrained('relacion_viaticos')
                  ->cascadeOnDelete();
            
            // Índice único para asegurar la relación 1 a 1
            $table->unique('relacion_viatico_id');
        });
    }

    public function down(): void
    {
        Schema::table('control_viajes', function (Blueprint $table) {
            $table->dropUnique(['relacion_viatico_id']);
            $table->dropConstrainedForeignId('relacion_viatico_id');
        });
    }
};