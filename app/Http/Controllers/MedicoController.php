<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MedicoController extends Controller
{
    public function index(Request $request): Response
    {
        $medico = $request->user();

        abort_unless($medico->isDoctor(), 403);

        // Cargar servicio y especialidades del médico.
        $medico->load(['servicio', 'especialidades']);

        $servicio = $medico->servicio;

        $citas = $servicio?->citas()
            ->with('user')
            ->orderBy('fecha_hora')
            ->get() ?? collect();

        return Inertia::render('medico/Index', [
            'medico' => $medico->name,
            'servicio' => $servicio?->nombre,

            // Especialidades del médico autenticado.
            'especialidades' => $medico->especialidades
                ->map(fn ($especialidad) => [
                    'id' => $especialidad->id,
                    'nombre' => $especialidad->nombre,
                    'principal' => (bool) $especialidad->pivot
                        ->getAttribute('principal'),
                ])->values(),

            'total' => $citas->count(),

            'hoy' => $citas->filter(
                fn ($cita) => $cita->fecha_hora->isToday()
            )->count(),

            'pendientes' => $citas
                ->where('estado', 'pendiente')
                ->count(),

            'atendidas' => $citas
                ->where('estado', 'atendida')
                ->count(),

            'citas' => $citas->map(fn ($cita) => [
                'id' => $cita->id,
                'paciente' => $cita->user->name,
                'fecha' => $cita->fecha_hora->format('d/m/Y H:i'),
                'estado' => $cita->estado,
            ])->values(),
        ]);
    }

    public function actualizarEstado(
        Request $request,
        Cita $cita
    ): RedirectResponse {
        $medico = $request->user();

        abort_unless($medico->isDoctor(), 403);

        $datos = $request->validate([
            'estado' => ['required', 'in:confirmada,atendida'],
        ]);

        DB::transaction(function () use ($medico, $cita, $datos) {
            // Comprobar que la cita continúa activa.
            $cita = Cita::findOrFail($cita->id);

            abort_unless(
                $cita->servicio()
                    ->where('medico_id', $medico->id)
                    ->exists(),
                403
            );

            $transiciones = [
                'pendiente' => 'confirmada',
                'confirmada' => 'atendida',
            ];

            if (
                ($transiciones[$cita->estado] ?? null)
                !== $datos['estado']
            ) {
                throw ValidationException::withMessages([
                    'estado' => 'El cambio de estado no está permitido.',
                ]);
            }

            $cita->update([
                'estado' => $datos['estado'],
            ]);
        });

        return back()->with(
            'success',
            'Estado de la cita actualizado correctamente.'
        );
    }
}
