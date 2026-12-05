<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Reporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReporteController extends Controller
{
    // Subir documentos
    public function store(Request $request, Cita $cita): RedirectResponse
    {
        abort_unless(
            $cita->user_id === $request->user()->id,
            403
        );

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

        $nombre = Str::random(40).'.'.$archivo->extension();

        $ruta = null;

        try {
            DB::transaction(function () use (
                $request,
                $cita,
                $archivo,
                $nombre,
                &$ruta
            ) {
                // Comprobar que la cita continúa activa.
                $citaActiva = Cita::findOrFail($cita->id);

                abort_unless(
                    $citaActiva->user_id === $request->user()->id,
                    403
                );

                $ruta = $archivo->storeAs(
                    '',
                    $nombre,
                    'reportes'
                );

                if ($ruta === false) {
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
                Storage::disk('reportes')->delete($ruta);
            }

            throw $e;
        }

        return back()->with(
            'success',
            'Documento guardado correctamente.'
        );
    }

    // Descargar documentos
    public function download(
        Request $request,
        Reporte $reporte
    ): StreamedResponse {
        $cita = Cita::findOrFail($reporte->cita_id);

        abort_unless(
            $cita->user_id === $request->user()->id,
            403
        );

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

    // Eliminar documentos
    public function destroy(
        Request $request,
        Reporte $reporte
    ): RedirectResponse {
        DB::transaction(function () use ($request, $reporte) {
            $reporteActual = Reporte::findOrFail($reporte->id);

            $cita = Cita::findOrFail($reporteActual->cita_id);

            abort_unless(
                $cita->user_id === $request->user()->id,
                403
            );

            if (Storage::disk('reportes')->exists($reporteActual->ruta)) {
                if (! Storage::disk('reportes')->delete($reporteActual->ruta)) {
                    throw ValidationException::withMessages([
                        'reporte' => 'No se pudo eliminar el documento.',
                    ]);
                }
            }

            $reporteActual->delete();
        });

        return back()->with(
            'success',
            'Documento eliminado correctamente.'
        );
    }
}
