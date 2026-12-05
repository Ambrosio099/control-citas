<?php

use App\Mail\ConfirmacionCita;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);
});

function datosCorreoCita(Servicio $servicio): array
{
    return [
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDays(2)
            ->setTime(10, 0)->format('Y-m-d H:i:s'),
        'notas' => 'Nota clinica confidencial de prueba',
    ];
}

test('envia un correo al registrar una cita correctamente', function () {
    Mail::fake();

    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->post('/citas', datosCorreoCita($this->servicio))
        ->assertRedirect('/citas')
        ->assertSessionHasNoErrors();

    Mail::assertSent(ConfirmacionCita::class, 1);

    $this->assertDatabaseCount('citas', 1);
});

test('envia el correo exclusivamente al propietario de la cita', function () {
    Mail::fake();

    $usuario = User::factory()->create();

    $otroUsuario = User::factory()->create();

    $this->actingAs($usuario)
        ->post('/citas', datosCorreoCita($this->servicio))
        ->assertRedirect('/citas');

    Mail::assertSent(
        ConfirmacionCita::class,
        function (ConfirmacionCita $correo) use ($usuario, $otroUsuario) {
            return $correo->hasTo($usuario->email)
                && ! $correo->hasTo($otroUsuario->email)
                && $correo->cita->user_id === $usuario->id
                && count($correo->to) === 1
                && empty($correo->cc)
                && empty($correo->bcc);
        }
    );
});

test('no envia correos cuando los datos son invalidos', function () {
    Mail::fake();

    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->post('/citas', [
            'servicio_id' => $this->servicio->id,
            'fecha_hora' => now()->subDay()
                ->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('fecha_hora');

    Mail::assertNothingSent();

    $this->assertDatabaseCount('citas', 0);
});

test('no envia otro correo cuando el horario esta ocupado', function () {
    Mail::fake();

    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $this->post('/citas', datosCorreoCita($this->servicio))
        ->assertRedirect('/citas');

    $this->post('/citas', datosCorreoCita($this->servicio))
        ->assertSessionHasErrors('fecha_hora');

    Mail::assertSent(ConfirmacionCita::class, 1);

    $this->assertDatabaseCount('citas', 1);
});

test('un visitante no puede generar correos de confirmacion', function () {
    Mail::fake();

    $this->post('/citas', datosCorreoCita($this->servicio))
        ->assertRedirect('/login');

    Mail::assertNothingSent();

    $this->assertDatabaseCount('citas', 0);
});

test('el correo contiene los detalles correctos de la cita', function () {
    $usuario = User::factory()->create([
        'name' => 'Paciente de prueba',
    ]);

    $cita = $usuario->citas()->create(
        datosCorreoCita($this->servicio)
    );

    $correo = new ConfirmacionCita($cita);

    $correo->assertHasSubject('Confirmación de tu cita médica');

    $correo->assertSeeInHtml('Paciente de prueba');
    $correo->assertSeeInHtml('Consulta general');
    $correo->assertSeeInHtml('30 minutos');
    $correo->assertSeeInHtml('400.00');
    $correo->assertSeeInHtml('10:00 AM');
    $correo->assertSeeInHtml(
        $cita->fecha_hora->format('d/m/Y')
    );
});

test('el correo no incluye notas clinicas ni archivos adjuntos', function () {
    $usuario = User::factory()->create();

    $cita = $usuario->citas()->create(
        datosCorreoCita($this->servicio)
    );

    $correo = new ConfirmacionCita($cita);

    $correo->assertDontSeeInHtml(
        'Nota clinica confidencial de prueba'
    );

    $correo->assertDontSeeInText(
        'Nota clinica confidencial de prueba'
    );

    expect($correo->attachments())->toBeEmpty();
});

test('la cita permanece registrada si falla el envio del correo', function () {
    $usuario = User::factory()->create();

    Mail::shouldReceive('to')
        ->once()
        ->with($usuario->email)
        ->andThrow(new RuntimeException('Fallo simulado de correo'));

    $this->actingAs($usuario)
        ->post('/citas', datosCorreoCita($this->servicio))
        ->assertRedirect('/citas')
        ->assertSessionHas('warning')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('citas', 1);

    expect(Cita::firstOrFail()->user_id)
        ->toBe($usuario->id);
});
