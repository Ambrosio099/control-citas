<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmacionCita;
use App\Models\Cita;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CitaController extends Controller
{
    public function index(Request $request): Response
    {
        $citas = $request->user()->citas()->with('servicio')
            ->orderBy('fecha_hora')->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'fecha' => $c->fecha_hora->format('d/m/Y H:i'),
                'estado' => $c->estado,
                'servicio' => $c->servicio->nombre,
                'notas' => $c->notas,
            ]);

        return Inertia::render('citas/Index', ['citas' => $citas]);
    }

    public function create(): Response
    {
        return Inertia::render('citas/Create', [
            'servicios' => Servicio::orderBy('nombre')
                ->get(['id', 'nombre', 'duracion_minutos']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'fecha_hora' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'notas' => ['nullable', 'string', 'max:500'],
        ], [
            'fecha_hora.after' => 'La cita debe ser en una fecha futura.',
        ]);

        $cita = DB::transaction(function () use ($request, $datos): Cita {
            $servicio = Servicio::findOrFail((int) $datos['servicio_id']);

            $inicio = Carbon::parse($datos['fecha_hora']);

            $this->validarHorario($servicio, $inicio);

            $datos['fecha_hora'] = $inicio->format('Y-m-d H:i:s');

            return $request->user()->citas()->create($datos);
        });

        // Enviar el correo después de guardar correctamente la cita.
        try {
            $cita->load(['user', 'servicio']);

            Mail::to($cita->user->email)
                ->send(new ConfirmacionCita($cita));
        } catch (Throwable $error) {
            // Registrar el fallo sin exponer información médica.
            Log::warning('No se pudo enviar el correo de confirmación.', [
                'cita_id' => $cita->id,
                'tipo_error' => $error::class,
            ]);

            return redirect('/citas')->with(
                'warning',
                'Tu cita fue registrada, pero no se pudo enviar el correo de confirmación.'
            );
        }

        return redirect('/citas');
    }

    public function show(Request $request, Cita $cita): Response
    {
        abort_unless($cita->user_id === $request->user()->id, 403);

        $cita->load(['servicio', 'reportes']);

        return Inertia::render('citas/Show', [
            'cita' => [
                'id' => $cita->id,
                'fecha' => $cita->fecha_hora->format('d/m/Y H:i'),
                'estado' => $cita->estado,
                'servicio' => $cita->servicio->nombre,
                'duracion' => $cita->servicio->duracion_minutos,
                'precio' => $cita->servicio->precio,
                'notas' => $cita->notas,
                'reportes' => $cita->reportes->map(fn ($reporte) => [
                    'id' => $reporte->id,
                    'nombre_original' => $reporte->nombre_original,
                    'tipo_mime' => $reporte->tipo_mime,
                    'tamano' => $reporte->tamano,
                    'fecha' => $reporte->created_at->format('d/m/Y H:i'),
                ])->values(),
            ],
        ]);
    }

    public function edit(Request $request, Cita $cita): Response
    {
        abort_unless($cita->user_id === $request->user()->id, 403);

        return Inertia::render('citas/Edit', [
            'cita' => [
                'id' => $cita->id,
                'servicio_id' => $cita->servicio_id,
                'fecha_hora' => $cita->fecha_hora->format('Y-m-d\TH:i'),
                'notas' => $cita->notas,
            ],
            'servicios' => Servicio::orderBy('nombre')
                ->get(['id', 'nombre', 'duracion_minutos']),
        ]);
    }

    public function update(Request $request, Cita $cita): RedirectResponse
    {
        abort_unless($cita->user_id === $request->user()->id, 403);

        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'fecha_hora' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'notas' => ['nullable', 'string', 'max:500'],
        ], [
            'fecha_hora.after' => 'La cita debe ser en una fecha futura.',
        ]);

        DB::transaction(function () use ($request, $datos, $cita) {
            // Verificar que la cita continúa activa.
            $citaActiva = Cita::findOrFail($cita->id);

            abort_unless(
                $citaActiva->user_id === $request->user()->id,
                403
            );

            $servicio = Servicio::findOrFail((int) $datos['servicio_id']);

            $inicio = Carbon::parse($datos['fecha_hora']);

            $this->validarHorario(
                $servicio,
                $inicio,
                $citaActiva->id
            );

            $datos['fecha_hora'] = $inicio->format('Y-m-d H:i:s');

            $citaActiva->update($datos);
        });

        return redirect('/citas');
    }

    public function disponibilidad(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'cita_id' => ['nullable', 'integer', 'exists:citas,id'],
        ]);

        $servicio = Servicio::findOrFail((int) $datos['servicio_id']);

        $fecha = Carbon::parse($datos['fecha']);

        $consulta = Cita::query()
            ->where('servicio_id', $servicio->id)
            ->whereDate('fecha_hora', $fecha->toDateString());

        if (! empty($datos['cita_id'])) {
            $cita = Cita::findOrFail((int) $datos['cita_id']);

            abort_unless($cita->user_id === $request->user()->id, 403);

            $consulta->where('id', '!=', $cita->id);
        }

        $citas = $consulta->get();

        $inicio = $fecha->copy()->setTime(9, 0);
        $cierre = $fecha->copy()->setTime(18, 0);

        $horarios = [];

        while ($inicio->copy()->addMinutes($servicio->duracion_minutos)->lte($cierre)) {
            $fin = $inicio->copy()->addMinutes($servicio->duracion_minutos);

            $ocupado = false;

            foreach ($citas as $existente) {
                $inicioExistente = $existente->fecha_hora;

                $finExistente = $inicioExistente->copy()
                    ->addMinutes($servicio->duracion_minutos);

                if ($inicio->lt($finExistente) && $fin->gt($inicioExistente)) {
                    $ocupado = true;
                    break;
                }
            }

            $horarios[] = [
                'hora' => $inicio->format('H:i'),
                'disponible' => ! $ocupado && $inicio->isFuture(),
            ];

            $inicio->addMinutes(15);
        }

        return response()->json([
            'horarios' => $horarios,
        ]);
    }

    private function validarHorario(
        Servicio $servicio,
        Carbon $inicio,
        ?int $citaIgnorada = null
    ): void {
        $fin = $inicio->copy()
            ->addMinutes($servicio->duracion_minutos);

        $apertura = $inicio->copy()->setTime(9, 0);

        $cierre = $inicio->copy()->setTime(18, 0);

        // Comprobar el horario de atención.
        if ($inicio->lt($apertura) || $fin->gt($cierre)) {
            throw ValidationException::withMessages([
                'fecha_hora' => 'La consulta debe realizarse dentro del horario de 9:00 a 18:00.',
            ]);
        }

        // Comprobar intervalos de 15 minutos.
        if ($inicio->minute % 15 !== 0 || $inicio->second !== 0) {
            throw ValidationException::withMessages([
                'fecha_hora' => 'Selecciona un horario en intervalos de 15 minutos.',
            ]);
        }

        // Buscar únicamente citas activas del mismo servicio.
        $consulta = Cita::query()
            ->where('servicio_id', $servicio->id)
            ->whereDate('fecha_hora', $inicio->toDateString());

        // Ignorar la cita que estamos editando.
        if ($citaIgnorada !== null) {
            $consulta->where('id', '!=', $citaIgnorada);
        }

        $citas = $consulta->get();

        // Comprobar superposiciones.
        foreach ($citas as $existente) {
            $inicioExistente = $existente->fecha_hora;

            $finExistente = $inicioExistente->copy()
                ->addMinutes($servicio->duracion_minutos);

            if (
                $inicio->lt($finExistente)
                && $fin->gt($inicioExistente)
            ) {
                throw ValidationException::withMessages([
                    'fecha_hora' => 'Este horario está ocupado. Por favor, selecciona otro horario disponible.',
                ]);
            }
        }
    }

    public function destroy(Request $request, Cita $cita): RedirectResponse
    {
        abort_unless(
            $cita->user_id === $request->user()->id,
            403
        );

        DB::transaction(function () use ($request, $cita) {
            // Comprobar que la cita continúa activa.
            $citaActiva = Cita::findOrFail($cita->id);

            abort_unless(
                $citaActiva->user_id === $request->user()->id,
                403
            );

            $citaActiva->load('reportes');

            // Eliminar los documentos físicos.
            foreach ($citaActiva->reportes as $reporte) {
                if (Storage::disk('reportes')->exists($reporte->ruta)) {
                    if (! Storage::disk('reportes')->delete($reporte->ruta)) {
                        throw ValidationException::withMessages([
                            'cita' => 'No se pudieron eliminar los documentos de la cita.',
                        ]);
                    }
                }
            }

            // Eliminar los registros de los documentos.
            $citaActiva->reportes()->delete();

            // Eliminar lógicamente la cita.
            $citaActiva->delete();
        });

        return back()->with(
            'success',
            'Cita cancelada correctamente.'
        );
    }
}
