
<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\MedicoController;
use App\Http\Controllers\ReporteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Página principal.
Route::inertia('/', 'Welcome')->name('home');

// Rutas para usuarios autenticados.
// La verificación de correo es opcional.
Route::middleware(['auth'])->group(function () {

    // Dashboard según el rol.
    Route::get('dashboard', function (Request $request) {
        $usuario = $request->user();

        if ($usuario->isDoctor()) {
            return redirect()->route('medico.index');
        }

        if ($usuario->isAdmin()) {
            return redirect()->route('admin.index');
        }

        abort_unless($usuario->isPatient(), 403);

        // Consulta base de las citas futuras del paciente.
        $consulta = $usuario->citas()
            ->where('fecha_hora', '>=', now());

        // Contar todas las citas futuras.
        $total = (clone $consulta)->count();

        // Recuperar únicamente las próximas cinco citas.
        $citas = $consulta
            ->with('servicio:id,nombre')
            ->orderBy('fecha_hora')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'total' => $total,

            'proximas' => $citas->map(fn ($c) => [
                'id' => $c->id,
                'fecha' => $c->fecha_hora->format('d/m/Y H:i'),
                'servicio' => $c->servicio->nombre,
                'estado' => $c->estado,
            ])->values(),
        ]);
    })->name('dashboard');

    // ==========================================
    // RUTAS EXCLUSIVAS DE PACIENTES
    // ==========================================

    Route::middleware('role:patient')->group(function () {

        Route::get(
            '/citas/disponibilidad',
            [CitaController::class, 'disponibilidad']
        )->name('citas.disponibilidad');

        Route::resource('citas', CitaController::class)
            ->only([
                'index',
                'create',
                'store',
                'show',
                'edit',
                'update',
                'destroy',
            ]);

        Route::post(
            '/citas/{cita}/reportes',
            [ReporteController::class, 'store']
        )->name('reportes.store');

        Route::get(
            '/reportes/{reporte}/download',
            [ReporteController::class, 'download']
        )->name('reportes.download');

        Route::delete(
            '/reportes/{reporte}',
            [ReporteController::class, 'destroy']
        )->name('reportes.destroy');

    });

    // ==========================================
    // RUTAS EXCLUSIVAS DE MÉDICOS
    // ==========================================

    Route::middleware('role:doctor')->group(function () {

        Route::get(
            '/medico',
            [MedicoController::class, 'index']
        )->name('medico.index');

        Route::patch(
            '/medico/citas/{cita}/estado',
            [MedicoController::class, 'actualizarEstado']
        )->name('medico.citas.estado');

    });

    // ==========================================
    // RUTAS EXCLUSIVAS DE ADMINISTRADORES
    // ==========================================

    Route::middleware('role:admin')->group(function () {

        Route::get(
            '/admin',
            [AdminController::class, 'index']
        )->name('admin.index');

        Route::post(
            '/admin/medicos',
            [AdminController::class, 'registrarMedico']
        )->name('admin.medicos.store');

        Route::post(
            '/admin/servicios',
            [AdminController::class, 'registrarServicio']
        )->name('admin.servicios.store');

        Route::put(
            '/admin/servicios/{servicio}',
            [AdminController::class, 'actualizarServicio']
        )->name('admin.servicios.update');

        // Asignar, cambiar o retirar médicos.
        Route::patch(
            '/admin/servicios/{servicio}/medico',
            [AdminController::class, 'asignarMedico']
        )->name('admin.servicios.medico');

        Route::patch(
            '/admin/medicos/{medico}/especialidades',
            [AdminController::class, 'actualizarEspecialidades']
        )->name('admin.medicos.especialidades');

    });

});

// Rutas de configuración de usuario.
require __DIR__.'/settings.php';
