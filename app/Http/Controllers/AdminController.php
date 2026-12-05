<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Especialidad;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    // Mostrar el panel administrativo.
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        return Inertia::render('admin/Index', [
            'estadisticas' => [
                'pacientes' => User::where('role', 'patient')->count(),
                'medicos' => User::where('role', 'doctor')->count(),
                'servicios' => Servicio::count(),
                'citas' => Cita::count(),
                'pendientes' => Cita::where('estado', 'pendiente')->count(),
                'confirmadas' => Cita::where('estado', 'confirmada')->count(),
                'atendidas' => Cita::where('estado', 'atendida')->count(),
            ],

            // Consultar pacientes registrados.
            'pacientes' => User::where('role', 'patient')
                ->select(['id', 'name', 'email', 'created_at'])
                ->withCount('citas')
                ->orderBy('name')
                ->get()
                ->map(fn ($paciente) => [
                    'id' => $paciente->id,
                    'nombre' => $paciente->name,
                    'email' => $paciente->email,
                    'fecha_registro' => $paciente->created_at?->format('d/m/Y'),
                    'total_citas' => $paciente->citas_count,
                ])->values(),

            // Consultar médicos y sus especialidades.
            'medicos' => User::where('role', 'doctor')
                ->with(['servicio', 'especialidades'])
                ->orderBy('name')
                ->get()
                ->map(fn ($medico) => [
                    'id' => $medico->id,
                    'nombre' => $medico->name,
                    'email' => $medico->email,
                    'servicio' => $medico->servicio?->nombre,
                    'especialidades' => $medico->especialidades
                        ->map(fn ($especialidad) => [
                            'id' => $especialidad->id,
                            'nombre' => $especialidad->nombre,
                            'principal' => (bool) $especialidad->pivot->getAttribute('principal'),
                        ])->values(),
                ])->values(),

            // Consultar servicios incluyendo su historial de citas.
            'servicios' => Servicio::with('medico')
                ->withCount([
                    'citas' => fn ($consulta) => $consulta->withTrashed(),
                ])
                ->orderBy('nombre')
                ->get()
                ->map(fn ($servicio) => [
                    'id' => $servicio->id,
                    'nombre' => $servicio->nombre,
                    'duracion' => $servicio->duracion_minutos,
                    'precio' => $servicio->precio,
                    'medico' => $servicio->medico?->name,
                    'medico_id' => $servicio->medico_id,
                    'tiene_citas' => $servicio->citas_count > 0,
                ])->values(),

            'serviciosDisponibles' => Servicio::whereNull('medico_id')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),

            'medicosDisponibles' => User::where('role', 'doctor')
                ->whereDoesntHave('servicio')
                ->orderBy('name')
                ->get(['id', 'name']),

            // Catálogo de especialidades disponibles.
            'especialidadesDisponibles' => Especialidad::orderBy('nombre')
                ->get(['id', 'nombre']),
        ]);
    }

    // Registrar un nuevo médico.
    public function registrarMedico(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
        ], [
            'nombre.required' => 'Escribe el nombre del médico.',
            'email.required' => 'Escribe un correo electrónico.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'email.unique' => 'Este correo ya está registrado.',
            'password.required' => 'Escribe una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 12 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'servicio_id.exists' => 'El servicio seleccionado no existe.',
        ]);

        DB::transaction(function () use ($datos) {
            $servicio = null;

            if (! empty($datos['servicio_id'])) {
                $servicio = Servicio::findOrFail(
                    (int) $datos['servicio_id']
                );

                if ($servicio->medico()->exists()) {
                    throw ValidationException::withMessages([
                        'servicio_id' => 'Este servicio ya tiene un médico asignado.',
                    ]);
                }
            }

            $medico = new User;

            $medico->name = $datos['nombre'];
            $medico->email = $datos['email'];
            $medico->password = $datos['password'];
            $medico->role = 'doctor';
            $medico->email_verified_at = Carbon::now();

            $medico->save();

            if ($servicio !== null) {
                $servicio->medico()->associate($medico);
                $servicio->save();
            }
        });

        return redirect()
            ->route('admin.index')
            ->with('success', 'Médico registrado correctamente.');
    }

    // Registrar un nuevo servicio.
    public function registrarServicio(
        Request $request
    ): RedirectResponse {
        abort_unless($request->user()->isAdmin(), 403);

        DB::transaction(function () use ($request) {
            $datos = $this->validarServicio($request);

            Servicio::create($datos);
        });

        return redirect()
            ->route('admin.index')
            ->with('success', 'Servicio registrado correctamente.');
    }

    // Actualizar un servicio existente.
    public function actualizarServicio(
        Request $request,
        Servicio $servicio
    ): RedirectResponse {
        abort_unless($request->user()->isAdmin(), 403);

        DB::transaction(function () use ($request, $servicio) {
            $servicio->refresh();

            $datos = $this->validarServicio($request, $servicio);

            // Proteger las citas existentes.
            if (
                (int) $datos['duracion_minutos'] !==
                    (int) $servicio->duracion_minutos
                && $servicio->citas()->withTrashed()->exists()
            ) {
                throw ValidationException::withMessages([
                    'duracion_minutos' => 'No puedes modificar la duración de un servicio que tiene citas registradas.',
                ]);
            }

            $servicio->update($datos);
        });

        return redirect()
            ->route('admin.index')
            ->with('success', 'Servicio actualizado correctamente.');
    }

    // Asignar, cambiar o retirar médicos de los servicios.
    public function asignarMedico(
        Request $request,
        Servicio $servicio
    ): RedirectResponse {
        abort_unless($request->user()->isAdmin(), 403);

        $datos = $request->validate([
            'medico_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'doctor'),
            ],
        ], [
            'medico_id.exists' => 'El usuario seleccionado no es un médico válido.',
        ]);

        DB::transaction(function () use ($datos, $servicio) {
            $servicio->refresh();

            $medicoId = $datos['medico_id'] !== null
                ? (int) $datos['medico_id']
                : null;

            // Si la asignación no cambia, no hacemos nada.
            if ($servicio->medico_id === $medicoId) {
                return;
            }

            // Proteger la privacidad de las citas existentes.
            if (
                $servicio->medico_id !== null
                && $servicio->citas()->withTrashed()->exists()
            ) {
                throw ValidationException::withMessages([
                    'medico_id' => 'No puedes cambiar o retirar al médico de un servicio que tiene citas registradas.',
                ]);
            }

            // Comprobar que el médico esté disponible.
            if ($medicoId !== null) {
                $ocupado = Servicio::where('medico_id', $medicoId)
                    ->where('id', '!=', $servicio->id)
                    ->exists();

                if ($ocupado) {
                    throw ValidationException::withMessages([
                        'medico_id' => 'Este médico ya tiene otro servicio asignado.',
                    ]);
                }
            }

            // Guardar o retirar la asignación.
            if ($medicoId === null) {
                $servicio->medico()->dissociate();
            } else {
                $medico = User::where('role', 'doctor')
                    ->findOrFail($medicoId);

                $servicio->medico()->associate($medico);
            }

            $servicio->save();
        });

        return redirect()
            ->route('admin.index')
            ->with('success', 'Asignación actualizada correctamente.');
    }

    // Administrar las especialidades de un médico.
    public function actualizarEspecialidades(
        Request $request,
        User $medico
    ): RedirectResponse {
        abort_unless($request->user()->isAdmin(), 403);

        abort_unless($medico->isDoctor(), 404);

        $datos = $request->validate([
            'especialidades' => [
                'present',
                'array',
            ],
            'especialidades.*' => [
                'required',
                'integer',
                'distinct',
                'exists:especialidades,id',
            ],
            'principal_id' => [
                'present',
                'nullable',
                'integer',
                'exists:especialidades,id',
            ],
        ], [
            'especialidades.present' => 'Debes enviar la selección de especialidades.',
            'especialidades.array' => 'La selección de especialidades no es válida.',
            'especialidades.*.distinct' => 'No puedes seleccionar una especialidad dos veces.',
            'especialidades.*.exists' => 'Una de las especialidades seleccionadas no existe.',
            'principal_id.exists' => 'La especialidad principal no existe.',
        ]);

        $especialidades = array_map(
            'intval',
            $datos['especialidades']
        );

        $principalId = $datos['principal_id'] !== null
            ? (int) $datos['principal_id']
            : null;

        // La especialidad principal debe estar seleccionada.
        if (
            $principalId !== null
            && ! in_array($principalId, $especialidades, true)
        ) {
            throw ValidationException::withMessages([
                'principal_id' => 'La especialidad principal debe pertenecer a las especialidades seleccionadas.',
            ]);
        }

        DB::transaction(function () use (
            $medico,
            $especialidades,
            $principalId
        ) {
            $medico->refresh();

            abort_unless($medico->isDoctor(), 404);

            $asociaciones = [];

            foreach ($especialidades as $especialidadId) {
                $asociaciones[$especialidadId] = [
                    'principal' => $especialidadId === $principalId,
                ];
            }

            // Sincronizar las asociaciones de la tabla pivote.
            $medico->especialidades()->sync($asociaciones);
        });

        return redirect()
            ->route('admin.index')
            ->with('success', 'Especialidades actualizadas correctamente.');
    }

    /**
     * Validaciones compartidas para crear y editar servicios.
     *
     * @return array<string, mixed>
     */
    private function validarServicio(
        Request $request,
        ?Servicio $servicio = null
    ): array {
        $nombreUnico = Rule::unique('servicios', 'nombre');

        if ($servicio !== null) {
            $nombreUnico->ignore($servicio->id);
        }

        return $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                $nombreUnico,
            ],
            'duracion_minutos' => [
                'required',
                'integer',
                'min:15',
                'max:540',
                'multiple_of:15',
            ],
            'precio' => [
                'required',
                'numeric',
                'min:0',
                'max:999999.99',
                'decimal:0,2',
            ],
        ], [
            'nombre.required' => 'Escribe el nombre del servicio.',
            'nombre.unique' => 'Ya existe un servicio con este nombre.',
            'duracion_minutos.required' => 'Escribe la duración del servicio.',
            'duracion_minutos.integer' => 'La duración debe ser un número entero.',
            'duracion_minutos.min' => 'La duración mínima es de 15 minutos.',
            'duracion_minutos.max' => 'La duración máxima es de 540 minutos.',
            'duracion_minutos.multiple_of' => 'La duración debe ser múltiplo de 15.',
            'precio.required' => 'Escribe el precio del servicio.',
            'precio.numeric' => 'El precio debe ser numérico.',
            'precio.min' => 'El precio no puede ser negativo.',
            'precio.max' => 'El precio supera el máximo permitido.',
            'precio.decimal' => 'El precio admite hasta dos decimales.',
        ]);
    }
}
