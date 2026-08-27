<?php
// database/migrations/xxxx_xx_xx_add_caletero_otros_a_tipo_baremo_sobrecargos.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE baremo_sobrecargos MODIFY tipo_baremo ENUM('peaje', 'comida', 'combustible', 'caletero', 'otros') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE baremo_sobrecargos MODIFY tipo_baremo ENUM('peaje', 'comida', 'combustible') NOT NULL");
    }
};
