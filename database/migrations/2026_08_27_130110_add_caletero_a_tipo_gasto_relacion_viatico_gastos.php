<?php
// database/migrations/xxxx_xx_xx_add_caletero_a_tipo_gasto_relacion_viatico_gastos.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE relacion_viatico_gastos MODIFY tipo_gasto ENUM('comida', 'peaje', 'combustible', 'caletero', 'comision_transferencia', 'otros') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE relacion_viatico_gastos MODIFY tipo_gasto ENUM('comida', 'peaje', 'combustible', 'comision_transferencia', 'otros') NOT NULL");
    }
};