<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes', function (Blueprint $table) {
            $table->foreignId('cita_id')
                ->constrained('citas')
                ->cascadeOnDelete();

            $table->string('nombre_original');
            $table->string('nombre_archivo')->unique();
            $table->string('ruta');
            $table->string('tipo_mime');
            $table->unsignedBigInteger('tamano');
        });
    }

    public function down(): void
    {
        Schema::table('reportes', function (Blueprint $table) {
            $table->dropForeign(['cita_id']);
            $table->dropUnique(['nombre_archivo']);

            $table->dropColumn([
                'cita_id',
                'nombre_original',
                'nombre_archivo',
                'ruta',
                'tipo_mime',
                'tamano',
            ]);
        });
    }
};
