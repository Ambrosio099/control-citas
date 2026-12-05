
<?php

use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// Crear un usuario administrador para las pruebas.
function crearAdminPrueba(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

// Crear un servicio de prueba.
function crearServicioAdmin(): Servicio
{
    return Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);
}

// 1. Un visitante no puede acceder al panel.
test('un visitante no puede acceder al panel administrativo', function () {
    $this->get('/admin')
        ->assertRedirect('/login');
});

// 2. Un paciente no puede acceder al panel.
test('un paciente no puede acceder al panel administrativo', function () {
    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    $this->actingAs($paciente)
        ->get('/admin')
        ->assertForbidden();
});

// 3. Un médico no puede acceder al panel.
test('un medico no puede acceder al panel administrativo', function () {
    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->actingAs($medico)
        ->get('/admin')
        ->assertForbidden();
});

// 4. Un administrador puede acceder al panel.
test('un administrador puede acceder al panel administrativo', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

// 5. El administrador puede registrar médicos.
test('un administrador puede registrar un medico', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->post('/admin/medicos', [
            'nombre' => 'Medico de prueba',
            'email' => 'doctor@prueba.test',
            'password' => 'PasswordPrueba123!',
            'password_confirmation' => 'PasswordPrueba123!',
        ])
        ->assertRedirect('/admin')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'doctor@prueba.test',
        'role' => 'doctor',
    ]);
});

// 6. La contraseña del médico se almacena con hash.
test('la contrasena del medico se almacena con hash', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->post('/admin/medicos', [
            'nombre' => 'Medico de prueba',
            'email' => 'doctor@prueba.test',
            'password' => 'PasswordPrueba123!',
            'password_confirmation' => 'PasswordPrueba123!',
        ])
        ->assertSessionHasNoErrors();

    $medico = User::where('email', 'doctor@prueba.test')
        ->firstOrFail();

    expect($medico->password)
        ->not->toBe('PasswordPrueba123!');

    expect(Hash::check(
        'PasswordPrueba123!',
        $medico->password
    ))->toBeTrue();
});

// 7. Un paciente no puede registrar médicos.
test('un paciente no puede registrar medicos', function () {
    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    $this->actingAs($paciente)
        ->post('/admin/medicos', [
            'nombre' => 'Medico no autorizado',
            'email' => 'intruso@prueba.test',
            'password' => 'PasswordPrueba123!',
            'password_confirmation' => 'PasswordPrueba123!',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('users', [
        'email' => 'intruso@prueba.test',
    ]);
});

// 8. No se permiten correos duplicados.
test('no se puede registrar un medico con correo duplicado', function () {
    $admin = crearAdminPrueba();

    $usuario = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/medicos', [
            'nombre' => 'Medico de prueba',
            'email' => $usuario->email,
            'password' => 'PasswordPrueba123!',
            'password_confirmation' => 'PasswordPrueba123!',
        ])
        ->assertSessionHasErrors('email');
});

// 9. No se permiten contraseñas demasiado cortas.
test('no se puede registrar un medico con contrasena corta', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->post('/admin/medicos', [
            'nombre' => 'Medico de prueba',
            'email' => 'doctor@prueba.test',
            'password' => '123',
            'password_confirmation' => '123',
        ])
        ->assertSessionHasErrors('password');
});

// 10. El administrador puede crear servicios.
test('un administrador puede crear servicios', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->post('/admin/servicios', [
            'nombre' => 'Consulta dental',
            'duracion_minutos' => 45,
            'precio' => 500,
        ])
        ->assertRedirect('/admin')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('servicios', [
        'nombre' => 'Consulta dental',
        'duracion_minutos' => 45,
        'precio' => 500,
    ]);
});

// 11. El administrador puede editar servicios.
test('un administrador puede editar servicios', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $this->actingAs($admin)
        ->put("/admin/servicios/{$servicio->id}", [
            'nombre' => 'Consulta general actualizada',
            'duracion_minutos' => 45,
            'precio' => 450,
        ])
        ->assertRedirect('/admin')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('servicios', [
        'id' => $servicio->id,
        'nombre' => 'Consulta general actualizada',
        'duracion_minutos' => 45,
        'precio' => 450,
    ]);
});

// 12. No se permiten precios negativos.
test('no se puede crear un servicio con precio negativo', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->post('/admin/servicios', [
            'nombre' => 'Consulta de prueba',
            'duracion_minutos' => 30,
            'precio' => -100,
        ])
        ->assertSessionHasErrors('precio');
});

// 13. La duración debe ser múltiplo de 15.
test('no se permite una duracion fuera de los intervalos', function () {
    $admin = crearAdminPrueba();

    $this->actingAs($admin)
        ->post('/admin/servicios', [
            'nombre' => 'Consulta de prueba',
            'duracion_minutos' => 17,
            'precio' => 400,
        ])
        ->assertSessionHasErrors('duracion_minutos');
});

// 14. El administrador puede asignar médicos.
test('un administrador puede asignar un medico a un servicio', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->actingAs($admin)
        ->patch("/admin/servicios/{$servicio->id}/medico", [
            'medico_id' => $medico->id,
        ])
        ->assertRedirect('/admin')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('servicios', [
        'id' => $servicio->id,
        'medico_id' => $medico->id,
    ]);
});

// 15. No se puede asignar un paciente como médico.
test('no se puede asignar un paciente como medico', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    $this->actingAs($admin)
        ->patch("/admin/servicios/{$servicio->id}/medico", [
            'medico_id' => $paciente->id,
        ])
        ->assertSessionHasErrors('medico_id');

    expect($servicio->fresh()->medico_id)->toBeNull();
});



// 16. Un médico no puede tener dos servicios asignados.
test('un medico no puede tener dos servicios asignados', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $otroServicio = Servicio::create([
        'nombre' => 'Consulta dental',
        'duracion_minutos' => 45,
        'precio' => 500,
    ]);

    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $servicio->medico()->associate($medico);
    $servicio->save();

    $this->actingAs($admin)
        ->patch("/admin/servicios/{$otroServicio->id}/medico", [
            'medico_id' => $medico->id,
        ])
        ->assertSessionHasErrors('medico_id');

    expect($otroServicio->fresh()->medico_id)->toBeNull();
});

// 17. Se puede retirar un médico si no existen citas.
test('se puede retirar un medico de un servicio sin citas', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $servicio->medico()->associate($medico);
    $servicio->save();

    $this->actingAs($admin)
        ->patch("/admin/servicios/{$servicio->id}/medico", [
            'medico_id' => null,
        ])
        ->assertRedirect('/admin')
        ->assertSessionHasNoErrors();

    expect($servicio->fresh()->medico_id)->toBeNull();
});

// 18. No se puede cambiar un médico si existen citas.
test('no se puede cambiar un medico cuando existen citas', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $nuevoMedico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $paciente = User::factory()->create();

    $servicio->medico()->associate($medico);
    $servicio->save();

    $paciente->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $this->actingAs($admin)
        ->patch("/admin/servicios/{$servicio->id}/medico", [
            'medico_id' => $nuevoMedico->id,
        ])
        ->assertSessionHasErrors('medico_id');

    expect($servicio->fresh()->medico_id)
        ->toBe($medico->id);
});

// 19. No se puede retirar un médico si existen citas.
test('no se puede retirar un medico cuando existen citas', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $paciente = User::factory()->create();

    $servicio->medico()->associate($medico);
    $servicio->save();

    $paciente->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $this->actingAs($admin)
        ->patch("/admin/servicios/{$servicio->id}/medico", [
            'medico_id' => null,
        ])
        ->assertSessionHasErrors('medico_id');

    expect($servicio->fresh()->medico_id)
        ->toBe($medico->id);
});

// 20. No se puede cambiar la duración si existen citas.
test('no se puede cambiar la duracion de un servicio con citas', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();
    $paciente = User::factory()->create();

    $paciente->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $this->actingAs($admin)
        ->put("/admin/servicios/{$servicio->id}", [
            'nombre' => $servicio->nombre,
            'duracion_minutos' => 60,
            'precio' => 400,
        ])
        ->assertSessionHasErrors('duracion_minutos');

    expect($servicio->fresh()->duracion_minutos)
        ->toBe(30);
});

// 21. No se permiten servicios con nombres duplicados.
test('no se permiten servicios con nombres duplicados', function () {
    $admin = crearAdminPrueba();
    $servicio = crearServicioAdmin();

    $this->actingAs($admin)
        ->post('/admin/servicios', [
            'nombre' => $servicio->nombre,
            'duracion_minutos' => 30,
            'precio' => 500,
        ])
        ->assertSessionHasErrors('nombre');
});

// 22. Un médico no puede crear servicios.
test('un medico no puede crear servicios', function () {
    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->actingAs($medico)
        ->post('/admin/servicios', [
            'nombre' => 'Servicio no autorizado',
            'duracion_minutos' => 30,
            'precio' => 400,
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('servicios', [
        'nombre' => 'Servicio no autorizado',
    ]);
});

// 23. Un paciente no puede modificar asignaciones.
test('un paciente no puede modificar asignaciones de medicos', function () {
    $paciente = User::factory()->create();
    $servicio = crearServicioAdmin();

    $medico = User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->actingAs($paciente)
        ->patch("/admin/servicios/{$servicio->id}/medico", [
            'medico_id' => $medico->id,
        ])
        ->assertForbidden();

    expect($servicio->fresh()->medico_id)->toBeNull();
});

// 24. El administrador no recibe contraseñas ni documentos
// en el listado de pacientes.
test('el listado administrativo protege los datos privados', function () {
    $admin = crearAdminPrueba();

    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    User::factory()->create([
        'role' => 'doctor',
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertInertia(fn ($page) => $page
            ->component('admin/Index')
            ->has('pacientes', 1)
            ->where('pacientes.0.id', $paciente->id)
            ->where('pacientes.0.nombre', $paciente->name)
            ->where('pacientes.0.email', $paciente->email)
            ->where('pacientes.0.total_citas', 0)
            ->missing('pacientes.0.password')
            ->missing('pacientes.0.reportes')
            ->missing('pacientes.0.remember_token')
            ->missing('pacientes.0.notas')
        );
});

// 25. El administrador no puede acceder a las citas
// privadas mediante las rutas de pacientes.
test('un administrador no puede acceder a una cita privada', function () {
    $admin = crearAdminPrueba();
    $paciente = User::factory()->create();
    $servicio = crearServicioAdmin();

    $cita = $paciente->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $this->actingAs($admin)
        ->get("/citas/{$cita->id}")
        ->assertForbidden();
});
