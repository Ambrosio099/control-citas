<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmacionCita;
use App\Models\Cita;
use App\Models\Servicio;
use App\Services\ArchivoPrivadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CitaController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Cita::class);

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
        Gate::authorize('create', Cita::class);

        return Inertia::render('citas/Create', [
            'servicios' => Servicio::orderBy('nombre')
                ->get(['id', 'nombre', 'duracion_minutos']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Cita::class);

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
        Gate::authorize('view', $cita);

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
        Gate::authorize('update', $cita);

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
        Gate::authorize('update', $cita);

        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'fecha_hora' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'notas' => ['nullable', 'string', 'max:500'],
        ], [
            'fecha_hora.after' => 'La cita debe ser en una fecha futura.',
        ]);

        DB::transaction(function () use ($datos, $cita) {
            // Verificar que la cita continúa activa.
            $citaActiva = Cita::findOrFail($cita->id);

            Gate::authorize('update', $citaActiva);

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
        Gate::authorize('create', Cita::class);

        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'cita_id' => ['nullable', 'integer', 'exists:citas,id'],
        ]);

        $servicio = Servicio::findOrFail((int) $datos['servicio_id']);

        $fecha = Carbon::parse($datos['fecha']);

        // Consultar por rango para facilitar el uso de índices.
        $consulta = Cita::query()
            ->where('servicio_id', $servicio->id)
            ->where('fecha_hora', '>=', $fecha->copy()->startOfDay())
            ->where('fecha_hora', '<', $fecha->copy()->addDay()->startOfDay());

        if (! empty($datos['cita_id'])) {
            $cita = Cita::findOrFail((int) $datos['cita_id']);

            Gate::authorize('update', $cita);

            $consulta->where('id', '!=', $cita->id);
        }

        // Recuperar únicamente las columnas necesarias.
        $citas = $consulta->get(['id', 'fecha_hora']);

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

        // Buscar únicamente citas activas del mismo servicio y día.
        $consulta = Cita::query()
            ->where('servicio_id', $servicio->id)
            ->where('fecha_hora', '>=', $inicio->copy()->startOfDay())
            ->where('fecha_hora', '<', $inicio->copy()->addDay()->startOfDay());

        // Ignorar la cita que estamos editando.
        if ($citaIgnorada !== null) {
            $consulta->where('id', '!=', $citaIgnorada);
        }

        // Evitar recuperar información innecesaria.
        $citas = $consulta->get(['id', 'fecha_hora']);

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

    public function destroy(
        Request $request,
        Cita $cita,
        ArchivoPrivadoService $archivos
    ): RedirectResponse {
        Gate::authorize('delete', $cita);

        DB::transaction(function () use ($cita, $archivos) {
            $citaActiva = Cita::findOrFail($cita->id);

            Gate::authorize('delete', $citaActiva);

            $citaActiva->load('reportes');

            foreach ($citaActiva->reportes as $reporte) {
                $ruta = $reporte->ruta;

                $archivos->eliminarReporte($reporte);

                DB::afterCommit(function () use ($archivos, $ruta) {
                    $archivos->procesarEliminacion($ruta);
                });
            }

            $citaActiva->delete();
        });

        return back()->with(
            'success',
            'Cita cancelada correctamente.'
        );
    }
}
