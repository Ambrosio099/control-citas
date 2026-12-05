<?php

namespace App\Services;

use App\Models\ArchivoPendienteEliminacion;
use App\Models\Reporte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Throwable;

class ArchivoPrivadoService
{
    private function validarRuta(string $ruta): void
    {
        if (preg_match('/\A[A-Za-z0-9]{40}\.(pdf|jpg|jpeg|png)\z/', $ruta) !== 1) {
            throw new LogicException(
                'La ruta del archivo privado no es valida.'
            );
        }
    }

    public function registrarEliminacion(string $ruta): void
    {
        $this->validarRuta($ruta);

        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'La eliminacion debe registrarse dentro de una transaccion.'
            );
        }

        ArchivoPendienteEliminacion::firstOrCreate([
            'ruta' => $ruta,
        ]);
    }

    public function eliminarReporte(Reporte $reporte): void
    {
        $this->registrarEliminacion($reporte->ruta);

        $reporte->delete();
    }

    public function procesarEliminacion(string $ruta): bool
    {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'El archivo debe eliminarse despues de confirmar la transaccion.'
            );
        }

        try {
            $this->validarRuta($ruta);

            return DB::transaction(function () use ($ruta): bool {
                $pendiente = ArchivoPendienteEliminacion::query()
                    ->where('ruta', $ruta)
                    ->first();

                if ($pendiente === null) {
                    return true;
                }

                if (Reporte::query()->where('ruta', $ruta)->exists()) {
                    throw new RuntimeException(
                        'El archivo todavia tiene un reporte asociado.'
                    );
                }

                $disco = Storage::disk('reportes');

                if ($disco->exists($ruta)) {
                    if (! $disco->delete($ruta)) {
                        throw new RuntimeException(
                            'No se pudo eliminar el archivo fisico.'
                        );
                    }
                }

                $pendiente->delete();

                return true;
            });
        } catch (Throwable $e) {
            try {
                ArchivoPendienteEliminacion::query()
                    ->where('ruta', $ruta)
                    ->increment('intentos', 1, [
                        'ultimo_intento_at' => now(),
                    ]);
            } catch (Throwable $errorRegistro) {
                Log::warning('No se pudo actualizar el intento de eliminacion.', [
                    'error' => $errorRegistro::class,
                ]);
            }

            Log::warning('Eliminacion de archivo privado pendiente.', [
                'error' => $e::class,
            ]);

            return false;
        }
    }
}
