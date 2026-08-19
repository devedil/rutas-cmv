<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('relacion_viaticos', function (Blueprint $table) {
            // Agregamos el nuevo campo
            $table->decimal('saldo_restante', 10, 2)->default(0)->after('total_gastado');
            
            // Eliminamos los campos que ya no aplican para la nueva lógica
            $table->dropColumn(['saldo', 'saldo_a_favor_de']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('relacion_viaticos', function (Blueprint $table) {
            // Eliminamos el campo nuevo
            $table->dropColumn('saldo_restante');
            
            // Revertimos agregando los campos anteriores por si hacemos rollback
            $table->decimal('saldo', 10, 2)->default(0)->after('total_gastado');
            $table->string('saldo_a_favor_de')->default('ninguno')->after('saldo');
        });
    }
};