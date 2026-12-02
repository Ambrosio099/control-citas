<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citas', function (Blueprint $table) {
            $table->dropUnique(['fecha_hora']);

            $table->unique(['servicio_id', 'fecha_hora']);
        });
    }

    public function down(): void
    {
        Schema::table('citas', function (Blueprint $table) {
            $table->unique(['fecha_hora']);

            $table->dropUnique(['servicio_id', 'fecha_hora']);
        });
    }
};
