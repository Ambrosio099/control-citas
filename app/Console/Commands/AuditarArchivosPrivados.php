<?php

namespace App\Console\Commands;

use App\Models\ArchivoPendienteEliminacion;
use App\Models\Reporte;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class AuditarArchivosPrivados extends Command
{
    protected $signature = 'reportes:auditar';

    protected $description = 'Audita la integridad de los documentos privados';

    public function handle(): int
    {
        $disco = Storage::disk('reportes');

        $rutasRegistradas = Reporte::query()
            ->pluck('ruta')
            ->unique()
            ->values();

        $rutasPendientes = ArchivoPendienteEliminacion::query()
            ->pluck('ruta')
            ->unique()
            ->values();

        $archivosFisicos = collect($disco->allFiles());

        $correctos = $rutasRegistradas
            ->intersect($archivosFisicos);

        $faltantes = $rutasRegistradas
            ->diff($archivosFisicos);

        $huerfanos = $archivosFisicos
            ->diff($rutasRegistradas)
            ->diff($rutasPendientes);

        $conflictos = $rutasPendientes
            ->intersect($rutasRegistradas);

        $this->info('Auditoria de archivos privados');

        $this->table(
            ['Concepto', 'Cantidad'],
            [
                ['Archivos fisicos', $archivosFisicos->count()],
                ['Rutas registradas', $rutasRegistradas->count()],
                ['Archivos correctos', $correctos->count()],
                ['Archivos faltantes', $faltantes->count()],
                ['Archivos huerfanos', $huerfanos->count()],
                ['Eliminaciones pendientes', $rutasPendientes->count()],
                ['Conflictos de referencias', $conflictos->count()],
            ]
        );

        if (
            $faltantes->isNotEmpty()
            || $huerfanos->isNotEmpty()
            || $conflictos->isNotEmpty()
        ) {
            $this->error('Se detectaron inconsistencias.');

            return self::FAILURE;
        }

        if ($rutasPendientes->isNotEmpty()) {
            $this->warn('Existen eliminaciones pendientes.');

            return self::FAILURE;
        }

        $this->info('No se detectaron inconsistencias.');

        return self::SUCCESS;
    }
}
