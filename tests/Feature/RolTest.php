<?php

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Función auxiliar para crear un médico con su servicio.
function crearMedicoConServicio(): User
{
    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);

    $servicio->medico()->associate($medico);
    $servicio->save();

    return $medico;
}

// Función auxiliar para crear una cita.
function crearCitaParaRol(User $medico): Cita
{
    $paciente = User::factory()->create();

    return $paciente->citas()->create([
        'servicio_id' => $medico->servicio->id,
        'fecha_hora' => now()->subDay()->setTime(10, 0),
        'estado' => 'pendiente',
        'notas' => 'Cita de prueba',
    ]);
}

// PRUEBA 1
test('un usuario nuevo tiene rol de paciente', function () {
    $usuario = User::factory()->create();

    expect($usuario->role)->toBe('patient');
    expect($usuario->isPatient())->toBeTrue();
});

// PRUEBA 2
test('un paciente no puede entrar al panel medico', function () {
    $paciente = User::factory()->create();

    $this->actingAs($paciente)
        ->get('/medico')
        ->assertForbidden();
});

// PRUEBA 3
test('un paciente no puede entrar al panel administrativo', function () {
    $paciente = User::factory()->create();

    $this->actingAs($paciente)
        ->get('/admin')
        ->assertForbidden();
});

// PRUEBA 4
test('un medico puede entrar a su panel', function () {
    $medico = crearMedicoConServicio();

    $this->actingAs($medico)
        ->get('/medico')
        ->assertOk();
});

// PRUEBA 5
test('un medico no puede entrar al panel del paciente', function () {
    $medico = crearMedicoConServicio();

    $this->actingAs($medico)
        ->get('/citas')
        ->assertForbidden();
});

// PRUEBA 6
test('un medico no puede entrar al panel administrativo', function () {
    $medico = crearMedicoConServicio();

    $this->actingAs($medico)
        ->get('/admin')
        ->assertForbidden();
});

// PRUEBA 7
test('el dashboard redirige al medico a su panel', function () {
    $medico = crearMedicoConServicio();

    $this->actingAs($medico)
        ->get('/dashboard')
        ->assertRedirect('/medico');
});

// PRUEBA 8
test('un medico puede confirmar una cita de su servicio', function () {
    $medico = crearMedicoConServicio();
    $cita = crearCitaParaRol($medico);

    $this->actingAs($medico)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'confirmada',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($cita->fresh()->estado)->toBe('confirmada');
});

// PRUEBA 9
test('un medico puede marcar una cita confirmada como atendida', function () {
    $medico = crearMedicoConServicio();
    $cita = crearCitaParaRol($medico);

    $cita->update([
        'estado' => 'confirmada',
    ]);

    $this->actingAs($medico)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'atendida',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($cita->fresh()->estado)->toBe('atendida');
});

// PRUEBA 10
test('un medico no puede modificar citas de otro servicio', function () {
    $medico1 = crearMedicoConServicio();
    $medico2 = crearMedicoConServicio();

    $cita = crearCitaParaRol($medico1);

    $this->actingAs($medico2)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'confirmada',
        ])
        ->assertForbidden();

    expect($cita->fresh()->estado)->toBe('pendiente');
});

// PRUEBA 11
test('un paciente no puede cambiar el estado de su cita', function () {
    $medico = crearMedicoConServicio();
    $cita = crearCitaParaRol($medico);

    $this->actingAs($cita->user)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'confirmada',
        ])
        ->assertForbidden();

    expect($cita->fresh()->estado)->toBe('pendiente');
});

// PRUEBA 12
test('una cita pendiente no puede pasar directamente a atendida', function () {
    $medico = crearMedicoConServicio();
    $cita = crearCitaParaRol($medico);

    $this->actingAs($medico)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'atendida',
        ])
        ->assertSessionHasErrors('estado');

    expect($cita->fresh()->estado)->toBe('pendiente');
});

// PRUEBA 13
test('una cita atendida no puede volver a confirmada', function () {
    $medico = crearMedicoConServicio();
    $cita = crearCitaParaRol($medico);

    $cita->update([
        'estado' => 'atendida',
    ]);

    $this->actingAs($medico)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'confirmada',
        ])
        ->assertSessionHasErrors('estado');

    expect($cita->fresh()->estado)->toBe('atendida');
});

// PRUEBA 14
test('un administrador puede entrar a su panel', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

// PRUEBA 15
test('el dashboard redirige al administrador a su panel', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertRedirect('/admin');
});
