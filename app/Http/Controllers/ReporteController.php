<?php

namespace App\Http\Controllers;

use App\Models\ArchivoPendienteEliminacion;
use App\Models\Cita;
use App\Models\Reporte;
use App\Services\ArchivoPrivadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReporteController extends Controller
{
    public function store(
        Request $request,
        Cita $cita,
        ArchivoPrivadoService $archivos
    ): RedirectResponse {
        Gate::authorize('subirReporte', $cita);

        $request->validate([
            'archivo' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        $archivo = $request->file('archivo');

        abort_unless($archivo instanceof UploadedFile, 422);

        $extension = $archivo->extension();

        if (! in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            throw ValidationException::withMessages([
                'archivo' => 'El formato del documento no es valido.',
            ]);
        }

        $ruta = null;

        try {
            DB::transaction(function () use (
                $cita,
                $archivo,
                $extension,
                &$ruta
            ) {
                $citaActiva = Cita::findOrFail($cita->id);

                Gate::authorize('subirReporte', $citaActiva);

                $disco = Storage::disk('reportes');

                do {
                    $nombre = Str::random(40).'.'.$extension;
                } while (
                    Reporte::query()->where('ruta', $nombre)->exists()
                    || ArchivoPendienteEliminacion::query()
                        ->where('ruta', $nombre)->exists()
                    || $disco->exists($nombre)
                );

                $ruta = $nombre;

                $resultado = $archivo->storeAs(
                    '',
                    $nombre,
                    'reportes'
                );

                if ($resultado !== $ruta) {
                    throw ValidationException::withMessages([
                        'archivo' => 'No se pudo guardar el documento.',
                    ]);
                }

                $citaActiva->reportes()->create([
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'nombre_archivo' => $nombre,
                    'ruta' => $ruta,
                    'tipo_mime' => $archivo->getMimeType(),
                    'tamano' => $archivo->getSize(),
                ]);
            });
        } catch (Throwable $e) {
            if (is_string($ruta)) {
                try {
                    DB::transaction(function () use ($archivos, $ruta) {
                        if (! Reporte::query()->where('ruta', $ruta)->exists()) {
                            $archivos->registrarEliminacion($ruta);

                            DB::afterCommit(function () use ($archivos, $ruta) {
                                $archivos->procesarEliminacion($ruta);
                            });
                        }
                    });
                } catch (Throwable $errorLimpieza) {
                    Log::warning('Fallo en la limpieza de un archivo privado.', [
                        'error' => $errorLimpieza::class,
                    ]);
                }
            }

            throw $e;
        }

        return back()->with(
            'success',
            'Documento guardado correctamente.'
        );
    }

    public function download(
        Request $request,
        Reporte $reporte
    ): StreamedResponse {
        Cita::findOrFail($reporte->cita_id);

        Gate::authorize('download', $reporte);

        abort_unless(
            Storage::disk('reportes')->exists($reporte->ruta),
            404
        );

        return Storage::disk('reportes')->download(
            $reporte->ruta,
            $reporte->nombre_original,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function destroy(
        Request $request,
        Reporte $reporte,
        ArchivoPrivadoService $archivos
    ): RedirectResponse {
        DB::transaction(function () use ($reporte, $archivos) {
            $reporteActual = Reporte::findOrFail($reporte->id);

            Cita::findOrFail($reporteActual->cita_id);

            Gate::authorize('delete', $reporteActual);

            $ruta = $reporteActual->ruta;

            $archivos->eliminarReporte($reporteActual);

            DB::afterCommit(function () use ($archivos, $ruta) {
                $archivos->procesarEliminacion($ruta);
            });
        });

        return back()->with(
            'success',
            'Documento retirado correctamente.'
        );
    }
}
