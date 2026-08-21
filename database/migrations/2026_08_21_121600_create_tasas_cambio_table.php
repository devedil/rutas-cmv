<?php
// database/migrations/xxxx_xx_xx_create_tasas_cambio_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasas_cambio', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->decimal('tasa', 12, 4);
            $table->string('fuente')->default('dolarapi_bcv');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasas_cambio');
    }
};