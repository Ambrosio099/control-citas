<?php

use App\Models\Cita;
use App\Models\Especialidad;
use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EspecialidadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

// FUNCIONES AUXILIARES

function crearAdminEspecialidades(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function crearMedicoEspecialidades(): User
{
    return User::factory()->create([
        'role' => 'doctor',
    ]);
}

function crearEspecialidadPrueba(
    string $nombre = 'Medicina general'
): Especialidad {
    return Especialidad::create([
        'nombre' => $nombre,
    ]);
}

// PRUEBAS DE SEEDERS Y RELACIONES

// 1. Generar el catálogo inicial.
test('el seeder genera las especialidades iniciales', function () {
    $this->seed(EspecialidadSeeder::class);

    expect(Especialidad::count())->toBe(10);

    $this->assertDatabaseHas('especialidades', [
        'nombre' => 'Medicina general',
    ]);
});

// 2. Evitar especialidades duplicadas.
test('el seeder no duplica especialidades', function () {
    $this->seed(EspecialidadSeeder::class);
    $this->seed(EspecialidadSeeder::class);

    expect(Especialidad::count())->toBe(10);
});

// 3. Conservar especialidades existentes.
test('el seeder conserva las especialidades existentes', function () {
    Especialidad::create([
        'nombre' => 'Neurología',
    ]);

    $this->seed(EspecialidadSeeder::class);

    expect(Especialidad::count())->toBe(11);

    $this->assertDatabaseHas('especialidades', [
        'nombre' => 'Neurología',
    ]);
});

// 4. Verificar el Seeder principal.
test('el seeder principal genera las especialidades', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Especialidad::count())->toBe(10);

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 5. Un médico puede tener varias especialidades.
test('un medico puede tener varias especialidades', function () {
    $medico = crearMedicoEspecialidades();

    $general = crearEspecialidadPrueba();

    $preventiva = crearEspecialidadPrueba(
        'Medicina preventiva'
    );

    $medico->especialidades()->attach([
        $general->id,
        $preventiva->id,
    ]);

    expect($medico->especialidades()->count())->toBe(2);
});

// 6. Una especialidad puede pertenecer a varios médicos.
test('una especialidad puede pertenecer a varios medicos', function () {
    $medico1 = crearMedicoEspecialidades();
    $medico2 = crearMedicoEspecialidades();

    $especialidad = crearEspecialidadPrueba();

    $medico1->especialidades()->attach($especialidad->id);
    $medico2->especialidades()->attach($especialidad->id);

    expect($especialidad->medicos()->count())->toBe(2);
});

// 7. Guardar información en la tabla pivote.
test('la tabla pivote guarda la especialidad principal', function () {
    $medico = crearMedicoEspecialidades();

    $especialidad = crearEspecialidadPrueba();

    $medico->especialidades()->attach($especialidad->id, [
        'principal' => true,
    ]);

    $this->assertDatabaseHas('especialidad_user', [
        'user_id' => $medico->id,
        'especialidad_id' => $especialidad->id,
        'principal' => true,
    ]);
});

// 8. Retirar una asociación sin eliminar registros.
test('se puede retirar una especialidad de un medico', function () {
    $medico = crearMedicoEspecialidades();

    $especialidad = crearEspecialidadPrueba();

    $medico->especialidades()->attach($especialidad->id);

    $medico->especialidades()->detach($especialidad->id);

    expect($medico->especialidades()->count())->toBe(0);

    $this->assertDatabaseHas('especialidades', [
        'id' => $especialidad->id,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $medico->id,
    ]);
});

// PRUEBAS DE SEGURIDAD

// 9. Bloquear visitantes.
test('un visitante no puede modificar especialidades', function () {
    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $this->patch(
        route('admin.medicos.especialidades', $medico),
        [
            'especialidades' => [$especialidad->id],
            'principal_id' => $especialidad->id,
        ]
    )->assertRedirect(route('login'));

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 10. Bloquear pacientes.
test('un paciente no puede modificar especialidades', function () {
    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $this->actingAs($paciente)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [$especialidad->id],
                'principal_id' => $especialidad->id,
            ]
        )->assertForbidden();

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 11. Bloquear médicos.
test('un medico no puede modificar sus especialidades', function () {
    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $this->actingAs($medico)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [$especialidad->id],
                'principal_id' => $especialidad->id,
            ]
        )->assertForbidden();

    $this->assertDatabaseCount('especialidad_user', 0);
});

// PRUEBAS DE ADMINISTRACIÓN

// 12. Asignar varias especialidades.
test('el administrador puede asignar varias especialidades', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();

    $general = crearEspecialidadPrueba();

    $preventiva = crearEspecialidadPrueba(
        'Medicina preventiva'
    );

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [
                    $general->id,
                    $preventiva->id,
                ],
                'principal_id' => $general->id,
            ]
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.index'));

    $this->assertDatabaseHas('especialidad_user', [
        'user_id' => $medico->id,
        'especialidad_id' => $general->id,
        'principal' => true,
    ]);

    $this->assertDatabaseHas('especialidad_user', [
        'user_id' => $medico->id,
        'especialidad_id' => $preventiva->id,
        'principal' => false,
    ]);

    expect($medico->especialidades()->count())->toBe(2);
});

// 13. Compartir especialidades entre médicos.
test('el administrador puede asignar una especialidad a varios medicos', function () {
    $admin = crearAdminEspecialidades();

    $medico1 = crearMedicoEspecialidades();
    $medico2 = crearMedicoEspecialidades();

    $especialidad = crearEspecialidadPrueba();

    $this->actingAs($admin);

    foreach ([$medico1, $medico2] as $medico) {
        $this->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [$especialidad->id],
                'principal_id' => $especialidad->id,
            ]
        )
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.index'));
    }

    expect($especialidad->medicos()->count())->toBe(2);

    $this->assertDatabaseCount('especialidad_user', 2);
});

// PRUEBAS DE VALIDACIÓN

// 14. Rechazar especialidades duplicadas.
test('no se permiten especialidades duplicadas', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [
                    $especialidad->id,
                    $especialidad->id,
                ],
                'principal_id' => null,
            ]
        )->assertSessionHasErrors('especialidades.0');

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 15. Rechazar especialidades inexistentes.
test('no se permiten especialidades inexistentes', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [999999],
                'principal_id' => null,
            ]
        )->assertSessionHasErrors('especialidades.0');

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 16. Validar la especialidad principal.
test('la especialidad principal debe estar seleccionada', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();

    $general = crearEspecialidadPrueba();

    $preventiva = crearEspecialidadPrueba(
        'Medicina preventiva'
    );

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [$general->id],
                'principal_id' => $preventiva->id,
            ]
        )->assertSessionHasErrors('principal_id');

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 17. Permitir una especialidad sin ser principal.
test('se permite no tener especialidad principal', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [$especialidad->id],
                'principal_id' => null,
            ]
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.index'));

    $this->assertDatabaseHas('especialidad_user', [
        'user_id' => $medico->id,
        'especialidad_id' => $especialidad->id,
        'principal' => false,
    ]);
});

// 18. Retirar todas las especialidades.
test('el administrador puede retirar todas las especialidades', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $medico->especialidades()->attach($especialidad->id);

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [],
                'principal_id' => null,
            ]
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.index'));

    expect($medico->especialidades()->count())->toBe(0);

    $this->assertDatabaseHas('especialidades', [
        'id' => $especialidad->id,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $medico->id,
    ]);
});

// 19. Impedir asignaciones a pacientes.
test('no se pueden asignar especialidades a un paciente', function () {
    $admin = crearAdminEspecialidades();

    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    $especialidad = crearEspecialidadPrueba();

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $paciente),
            [
                'especialidades' => [$especialidad->id],
                'principal_id' => $especialidad->id,
            ]
        )->assertNotFound();

    $this->assertDatabaseCount('especialidad_user', 0);
});

// 20. Cambiar la especialidad principal.
test('se puede cambiar la especialidad principal', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();

    $general = crearEspecialidadPrueba();

    $preventiva = crearEspecialidadPrueba(
        'Medicina preventiva'
    );

    $medico->especialidades()->attach([
        $general->id => ['principal' => true],
        $preventiva->id => ['principal' => false],
    ]);

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [
                    $general->id,
                    $preventiva->id,
                ],
                'principal_id' => $preventiva->id,
            ]
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.index'));

    $this->assertDatabaseHas('especialidad_user', [
        'user_id' => $medico->id,
        'especialidad_id' => $general->id,
        'principal' => false,
    ]);

    $this->assertDatabaseHas('especialidad_user', [
        'user_id' => $medico->id,
        'especialidad_id' => $preventiva->id,
        'principal' => true,
    ]);

    $this->assertDatabaseCount('especialidad_user', 2);
});

// PRUEBAS DE INTEGRACIÓN

// 21. Proteger las especialidades de otros médicos.
test('el panel medico muestra unicamente sus propias especialidades', function () {
    $medico1 = crearMedicoEspecialidades();
    $medico2 = crearMedicoEspecialidades();

    $general = crearEspecialidadPrueba();

    $nutricion = crearEspecialidadPrueba('Nutrición');

    $medico1->especialidades()->attach($general->id, [
        'principal' => true,
    ]);

    $medico2->especialidades()->attach($nutricion->id);

    $this->actingAs($medico1)
        ->get(route('medico.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('medico/Index')
            ->has('especialidades', 1)
            ->where('especialidades.0.id', $general->id)
            ->where(
                'especialidades.0.nombre',
                'Medicina general'
            )
            ->where('especialidades.0.principal', true)
        );
});

// 22. Mostrar especialidades en el panel administrativo.
test('el panel administrativo recibe las especialidades', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();
    $especialidad = crearEspecialidadPrueba();

    $medico->especialidades()->attach($especialidad->id, [
        'principal' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Index')
            ->has('medicos', 1)
            ->where('medicos.0.id', $medico->id)
            ->has('medicos.0.especialidades', 1)
            ->where(
                'medicos.0.especialidades.0.id',
                $especialidad->id
            )
            ->where(
                'medicos.0.especialidades.0.principal',
                true
            )
            ->has('especialidadesDisponibles', 1)
            ->where(
                'especialidadesDisponibles.0.nombre',
                'Medicina general'
            )
        );
});

// 23. Conservar servicios y citas.
test('las especialidades no modifican los servicios ni las citas', function () {
    $admin = crearAdminEspecialidades();
    $medico = crearMedicoEspecialidades();

    $paciente = User::factory()->create([
        'role' => 'patient',
    ]);

    $especialidad = crearEspecialidadPrueba();

    $servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);

    $servicio->medico()->associate($medico);
    $servicio->save();

    $cita = Cita::create([
        'user_id' => $paciente->id,
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->setTime(10, 0),
        'estado' => 'pendiente',
        'notas' => 'Cita de prueba',
    ]);

    $servicioOriginal = $servicio->getAttributes();
    $citaOriginal = $cita->refresh()->getAttributes();

    $this->actingAs($admin)
        ->patch(
            route('admin.medicos.especialidades', $medico),
            [
                'especialidades' => [$especialidad->id],
                'principal_id' => $especialidad->id,
            ]
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.index'));

    $this->assertDatabaseHas('servicios', [
        'id' => $servicio->id,
        'medico_id' => $medico->id,
    ]);

    $this->assertDatabaseHas('citas', [
        'id' => $cita->id,
        'user_id' => $paciente->id,
        'servicio_id' => $servicio->id,
        'estado' => 'pendiente',
    ]);

    expect($servicio->refresh()->getAttributes())
        ->toEqual($servicioOriginal);

    expect($cita->refresh()->getAttributes())
        ->toEqual($citaOriginal);

    $this->assertDatabaseCount('citas', 1);
    $this->assertDatabaseCount('servicios', 1);
});
