<?php

namespace App\Console\Commands;

use App\Models\ArchivoPendienteEliminacion;
use App\Services\ArchivoPrivadoService;
use Illuminate\Console\Command;

class ProcesarArchivosPendientes extends Command
{
    protected $signature = 'reportes:procesar-pendientes';

    protected $description = 'Reintenta la eliminación de archivos privados pendientes';

    public function handle(ArchivoPrivadoService $servicio): int
    {
        $exitosos = 0;
        $fallidos = 0;

        $pendientes = ArchivoPendienteEliminacion::query()
            ->lazyById(100);

        foreach ($pendientes as $pendiente) {
            if ($servicio->procesarEliminacion($pendiente->ruta)) {
                $exitosos++;
            } else {
                $fallidos++;
            }
        }

        $this->info("Eliminaciones exitosas: {$exitosos}");

        if ($fallidos > 0) {
            $this->warn("Eliminaciones pendientes: {$fallidos}");

            return self::FAILURE;
        }

        $this->info('No quedan fallos en las eliminaciones procesadas.');

        return self::SUCCESS;
    }
}
