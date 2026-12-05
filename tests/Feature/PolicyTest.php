<?php

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->propietario = User::factory()->create();

    $this->otroPaciente = User::factory()->create();

    $this->medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->otroMedico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);

    $this->servicio->medico()->associate($this->medico);
    $this->servicio->save();

    $this->cita = $this->propietario->citas()->create([
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->addDays(2)->setTime(10, 0),
        'estado' => 'pendiente',
        'notas' => 'Informacion privada de prueba',
    ]);

    $this->reporte = $this->cita->reportes()->create([
        'nombre_original' => 'documento.pdf',
        'nombre_archivo' => 'documento-prueba.pdf',
        'ruta' => 'documento-prueba.pdf',
        'tipo_mime' => 'application/pdf',
        'tamano' => 1024,
    ]);
});

test('el propietario puede realizar operaciones sobre su cita', function ($permiso) {
    expect(
        Gate::forUser($this->propietario)
            ->allows($permiso, $this->cita)
    )->toBeTrue();
})->with([
    'view',
    'update',
    'delete',
    'subirReporte',
]);

test('otro paciente no puede acceder a una cita ajena', function ($permiso) {
    expect(
        Gate::forUser($this->otroPaciente)
            ->denies($permiso, $this->cita)
    )->toBeTrue();
})->with([
    'view',
    'update',
    'delete',
    'subirReporte',
]);

test('el propietario puede acceder a sus documentos', function ($permiso) {
    expect(
        Gate::forUser($this->propietario)
            ->allows($permiso, $this->reporte)
    )->toBeTrue();
})->with([
    'view',
    'download',
    'delete',
]);

test('otro paciente no puede acceder a documentos ajenos', function ($permiso) {
    expect(
        Gate::forUser($this->otroPaciente)
            ->denies($permiso, $this->reporte)
    )->toBeTrue();
})->with([
    'view',
    'download',
    'delete',
]);

test('el medico asignado puede cambiar el estado', function () {
    expect(
        Gate::forUser($this->medico)
            ->allows('actualizarEstado', $this->cita)
    )->toBeTrue();
});

test('otro medico no puede cambiar el estado', function () {
    expect(
        Gate::forUser($this->otroMedico)
            ->denies('actualizarEstado', $this->cita)
    )->toBeTrue();
});

test('el paciente no puede cambiar el estado medico', function () {
    expect(
        Gate::forUser($this->propietario)
            ->denies('actualizarEstado', $this->cita)
    )->toBeTrue();
});

test('el administrador no puede cambiar el estado medico', function () {
    expect(
        Gate::forUser($this->admin)
            ->denies('actualizarEstado', $this->cita)
    )->toBeTrue();
});

test('el medico no puede descargar documentos del paciente', function () {
    expect(
        Gate::forUser($this->medico)
            ->denies('download', $this->reporte)
    )->toBeTrue();
});

test('el administrador no puede descargar documentos del paciente', function () {
    expect(
        Gate::forUser($this->admin)
            ->denies('download', $this->reporte)
    )->toBeTrue();
});

test('el administrador no puede eliminar documentos del paciente', function () {
    expect(
        Gate::forUser($this->admin)
            ->denies('delete', $this->reporte)
    )->toBeTrue();
});

test('el medico no puede eliminar documentos del paciente', function () {
    expect(
        Gate::forUser($this->medico)
            ->denies('delete', $this->reporte)
    )->toBeTrue();
});

test('un paciente no verificado puede gestionar su cita', function ($permiso) {
    $this->propietario->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->propietario)
            ->allows($permiso, $this->cita)
    )->toBeTrue();
})->with([
    'view',
    'update',
    'delete',
    'subirReporte',
]);

test('un paciente no verificado puede gestionar sus documentos', function ($permiso) {
    $this->propietario->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->propietario)
            ->allows($permiso, $this->reporte)
    )->toBeTrue();
})->with([
    'view',
    'download',
    'delete',
]);

test('un medico no verificado puede cambiar estados de sus citas', function () {
    $this->medico->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->medico)
            ->allows('actualizarEstado', $this->cita)
    )->toBeTrue();
});

test('una cita cancelada no puede consultarse mediante la policy', function () {
    $this->cita->delete();

    expect(
        Gate::forUser($this->propietario)
            ->denies('view', $this->cita)
    )->toBeTrue();
});

test('los documentos de una cita cancelada no pueden descargarse', function () {
    $this->cita->delete();

    expect(
        Gate::forUser($this->propietario)
            ->denies('download', $this->reporte)
    )->toBeTrue();
});

test('el propietario no tiene permiso para restaurar una cita', function () {
    $this->cita->delete();

    expect(
        Gate::forUser($this->propietario)
            ->denies('restore', $this->cita)
    )->toBeTrue();
});

test('el propietario no tiene permiso para eliminar definitivamente una cita', function () {
    expect(
        Gate::forUser($this->propietario)
            ->denies('forceDelete', $this->cita)
    )->toBeTrue();
});

test('un paciente verificado puede agendar citas', function () {
    expect(
        Gate::forUser($this->propietario)
            ->allows('create', Cita::class)
    )->toBeTrue();
});

test('un paciente no verificado puede agendar citas', function () {
    $this->propietario->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->propietario)
            ->allows('create', Cita::class)
    )->toBeTrue();
});

test('un paciente no verificado no puede acceder a citas ajenas', function ($permiso) {
    $this->otroPaciente->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->otroPaciente)
            ->denies($permiso, $this->cita)
    )->toBeTrue();
})->with([
    'view',
    'update',
    'delete',
    'subirReporte',
]);

test('un paciente no verificado no puede acceder a documentos ajenos', function ($permiso) {
    $this->otroPaciente->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->otroPaciente)
            ->denies($permiso, $this->reporte)
    )->toBeTrue();
})->with([
    'view',
    'download',
    'delete',
]);

test('un medico no verificado no puede cambiar estados de citas ajenas', function () {
    $this->otroMedico->forceFill([
        'email_verified_at' => null,
    ])->save();

    expect(
        Gate::forUser($this->otroMedico)
            ->denies('actualizarEstado', $this->cita)
    )->toBeTrue();
});
