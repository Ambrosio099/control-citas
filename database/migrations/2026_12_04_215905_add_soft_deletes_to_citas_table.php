<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citas', function (Blueprint $table) {
            $table->softDeletes();
        });

        // Crear una restricción única para citas activas.
        DB::statement(
            'CREATE UNIQUE INDEX citas_horario_activo_unique
            ON citas (servicio_id, fecha_hora)
            WHERE deleted_at IS NULL'
        );

        // Retirar la restricción única anterior.
        Schema::table('citas', function (Blueprint $table) {
            $table->dropUnique(['servicio_id', 'fecha_hora']);
        });
    }

    public function down(): void
    {
        // Impedir una reversión que genere horarios duplicados.
        $duplicados = DB::table('citas')
            ->select('servicio_id', 'fecha_hora')
            ->groupBy('servicio_id', 'fecha_hora')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicados) {
            throw new RuntimeException(
                'No se puede revertir la migración porque existen horarios duplicados en el historial.'
            );
        }

        Schema::table('citas', function (Blueprint $table) {
            $table->unique(['servicio_id', 'fecha_hora']);
        });

        DB::statement(
            'DROP INDEX citas_horario_activo_unique'
        );

        Schema::table('citas', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
