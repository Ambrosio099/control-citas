<?php

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crearServicioAgenda(): Servicio
{
    return Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);
}

function datosAgenda(Servicio $servicio, string $hora): array
{
    return [
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->format('Y-m-d').' '.$hora.':00',
        'notas' => 'Cita de prueba',
    ];
}

test('permite reservar a la misma hora en diferentes servicios', function () {
    $usuario = User::factory()->create();

    $servicio1 = crearServicioAgenda();

    $servicio2 = Servicio::create([
        'nombre' => 'Consulta dental',
        'duracion_minutos' => 45,
        'precio' => 500,
    ]);

    $this->actingAs($usuario);

    $this->post('/citas', datosAgenda($servicio1, '10:00'))
        ->assertRedirect('/citas');

    $this->post('/citas', datosAgenda($servicio2, '10:00'))
        ->assertRedirect('/citas');

    $this->assertDatabaseCount('citas', 2);
});

test('rechaza dos citas a la misma hora en el mismo servicio', function () {
    $usuario1 = User::factory()->create();
    $usuario2 = User::factory()->create();

    $servicio = crearServicioAgenda();

    $this->actingAs($usuario1)
        ->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $this->actingAs($usuario2)
        ->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertSessionHasErrors('fecha_hora');

    $this->assertDatabaseCount('citas', 1);
});

test('rechaza consultas con horarios superpuestos', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $this->actingAs($usuario);

    $this->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $this->post('/citas', datosAgenda($servicio, '10:15'))
        ->assertSessionHasErrors('fecha_hora');

    $this->post('/citas', datosAgenda($servicio, '09:45'))
        ->assertSessionHasErrors('fecha_hora');

    $this->assertDatabaseCount('citas', 1);
});

test('permite reservar cuando termina otra consulta', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $this->actingAs($usuario);

    $this->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $this->post('/citas', datosAgenda($servicio, '10:30'))
        ->assertRedirect('/citas');

    $this->assertDatabaseCount('citas', 2);
});

test('permite una consulta que termina exactamente a las 18 horas', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $this->actingAs($usuario)
        ->post('/citas', datosAgenda($servicio, '17:30'))
        ->assertRedirect('/citas');

    $this->assertDatabaseCount('citas', 1);
});

test('rechaza una consulta que termina despues del cierre', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $this->actingAs($usuario)
        ->post('/citas', datosAgenda($servicio, '17:45'))
        ->assertSessionHasErrors('fecha_hora');

    $this->assertDatabaseCount('citas', 0);
});

test('rechaza horarios fuera de los intervalos de 15 minutos', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $this->actingAs($usuario)
        ->post('/citas', datosAgenda($servicio, '10:07'))
        ->assertSessionHasErrors('fecha_hora');

    $this->assertDatabaseCount('citas', 0);
});

test('devuelve correctamente los horarios disponibles y ocupados', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $fecha = now()->addDay()->format('Y-m-d');

    $this->actingAs($usuario);

    $this->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $respuesta = $this->getJson(
        "/citas/disponibilidad?servicio_id={$servicio->id}&fecha={$fecha}"
    );

    $respuesta->assertOk()
        ->assertJsonFragment([
            'hora' => '09:30',
            'disponible' => true,
        ])
        ->assertJsonFragment([
            'hora' => '09:45',
            'disponible' => false,
        ])
        ->assertJsonFragment([
            'hora' => '10:00',
            'disponible' => false,
        ])
        ->assertJsonFragment([
            'hora' => '10:15',
            'disponible' => false,
        ])
        ->assertJsonFragment([
            'hora' => '10:30',
            'disponible' => true,
        ]);
});

test('no permite ignorar una cita de otro usuario', function () {
    $propietario = User::factory()->create();

    $otroUsuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $fecha = now()->addDay()->format('Y-m-d');

    $this->actingAs($propietario)
        ->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $cita = $propietario->citas()->firstOrFail();

    $this->actingAs($otroUsuario)
        ->getJson(
            "/citas/disponibilidad?servicio_id={$servicio->id}&fecha={$fecha}&cita_id={$cita->id}"
        )
        ->assertForbidden();
});

test('permite ignorar la propia cita al consultar disponibilidad', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $fecha = now()->addDay()->format('Y-m-d');

    $this->actingAs($usuario)
        ->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $cita = $usuario->citas()->firstOrFail();

    $this->getJson(
        "/citas/disponibilidad?servicio_id={$servicio->id}&fecha={$fecha}&cita_id={$cita->id}"
    )->assertOk()
        ->assertJsonFragment([
            'hora' => '10:00',
            'disponible' => true,
        ]);
});

test('rechaza consultar disponibilidad sin iniciar sesion', function () {
    $servicio = crearServicioAgenda();

    $fecha = now()->addDay()->format('Y-m-d');

    $this->getJson(
        "/citas/disponibilidad?servicio_id={$servicio->id}&fecha={$fecha}"
    )->assertUnauthorized();
});

test('libera el horario cuando se cancela una cita', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $fecha = now()->addDay()->format('Y-m-d');

    $this->actingAs($usuario)
        ->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $cita = $usuario->citas()->firstOrFail();

    $url = "/citas/disponibilidad?servicio_id={$servicio->id}&fecha={$fecha}";

    $this->getJson($url)
        ->assertOk()
        ->assertJsonFragment([
            'hora' => '10:00',
            'disponible' => false,
        ]);

    $this->delete("/citas/{$cita->id}")
        ->assertRedirect();

    $this->assertSoftDeleted('citas', [
        'id' => $cita->id,
    ]);

    $this->assertDatabaseCount('citas', 1);

    expect(Cita::count())->toBe(0);

    $this->getJson($url)
        ->assertOk()
        ->assertJsonFragment([
            'hora' => '10:00',
            'disponible' => true,
        ]);

    $this->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $this->assertDatabaseCount('citas', 2);

    expect(Cita::count())->toBe(1);

    expect(Cita::onlyTrashed()->count())->toBe(1);
});

test('libera el horario anterior cuando se reprograma una cita', function () {
    $usuario = User::factory()->create();

    $servicio = crearServicioAgenda();

    $fecha = now()->addDay()->format('Y-m-d');

    $this->actingAs($usuario)
        ->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $cita = $usuario->citas()->firstOrFail();

    $url = "/citas/disponibilidad?servicio_id={$servicio->id}&fecha={$fecha}";

    $this->getJson($url)
        ->assertOk()
        ->assertJsonFragment([
            'hora' => '10:00',
            'disponible' => false,
        ]);

    $this->put("/citas/{$cita->id}", datosAgenda($servicio, '12:00'))
        ->assertRedirect('/citas');

    $this->getJson($url)
        ->assertOk()
        ->assertJsonFragment([
            'hora' => '10:00',
            'disponible' => true,
        ])
        ->assertJsonFragment([
            'hora' => '12:00',
            'disponible' => false,
        ]);

    $this->assertDatabaseCount('citas', 1);

    $this->post('/citas', datosAgenda($servicio, '10:00'))
        ->assertRedirect('/citas');

    $this->assertDatabaseCount('citas', 2);
});
