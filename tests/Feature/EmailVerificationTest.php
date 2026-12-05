<?php

use App\Models\Servicio;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('un usuario no verificado puede entrar al dashboard', function () {
    $usuario = User::factory()->unverified()->create();

    $this->actingAs($usuario)
        ->get('/dashboard')
        ->assertOk();
});

test('un usuario no verificado puede consultar sus citas', function () {
    $usuario = User::factory()->unverified()->create();

    $this->actingAs($usuario)
        ->get('/citas')
        ->assertOk();
});

test('un usuario no verificado puede agendar citas', function () {
    Mail::fake();

    $usuario = User::factory()->unverified()->create();

    $servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);

    $fecha = now()->addDays(2)->setTime(10, 0);

    $this->actingAs($usuario)
        ->post('/citas', [
            'servicio_id' => $servicio->id,
            'fecha_hora' => $fecha->format('Y-m-d H:i:s'),
            'notas' => 'Cita de prueba sin correo verificado',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $this->assertDatabaseHas('citas', [
        'user_id' => $usuario->id,
        'servicio_id' => $servicio->id,
        'estado' => 'pendiente',
    ]);

    expect($usuario->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('un usuario no verificado puede abrir la pantalla de verificacion', function () {
    $usuario = User::factory()->unverified()->create();

    $this->actingAs($usuario)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->component('auth/VerifyEmail')
        );
});

test('un usuario verificado puede consultar sus citas', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->get('/citas')
        ->assertOk();
});

test('el registro envia una notificacion de verificacion', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Paciente de prueba',
        'email' => 'paciente@example.com',
        'password' => 'PasswordSeguro123!',
        'password_confirmation' => 'PasswordSeguro123!',
    ])->assertSessionHasNoErrors();

    $usuario = User::where('email', 'paciente@example.com')
        ->firstOrFail();

    expect($usuario->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo(
        $usuario,
        VerifyEmail::class
    );
});

test('un usuario puede solicitar otro correo de verificacion', function () {
    Notification::fake();

    $usuario = User::factory()->unverified()->create();

    $this->actingAs($usuario)
        ->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo(
        $usuario,
        VerifyEmail::class
    );
});

test('un enlace valido verifica el correo del usuario', function () {
    $usuario = User::factory()->unverified()->create();

    $enlace = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'id' => $usuario->id,
            'hash' => sha1($usuario->email),
        ]
    );

    $this->actingAs($usuario)
        ->get($enlace)
        ->assertRedirect();

    expect($usuario->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('un enlace manipulado no permite verificar el correo', function () {
    $usuario = User::factory()->unverified()->create();

    $enlace = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'id' => $usuario->id,
            'hash' => sha1($usuario->email),
        ]
    );

    $enlace = str_replace(
        sha1($usuario->email),
        sha1('correo-falso@example.com'),
        $enlace
    );

    $this->actingAs($usuario)
        ->get($enlace)
        ->assertForbidden();

    expect($usuario->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('un enlace expirado no permite verificar el correo', function () {
    $usuario = User::factory()->unverified()->create();

    $enlace = URL::temporarySignedRoute(
        'verification.verify',
        now()->subMinute(),
        [
            'id' => $usuario->id,
            'hash' => sha1($usuario->email),
        ]
    );

    $this->actingAs($usuario)
        ->get($enlace)
        ->assertForbidden();

    expect($usuario->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('un usuario no puede verificar la cuenta de otra persona', function () {
    $usuario = User::factory()->unverified()->create();
    $otroUsuario = User::factory()->unverified()->create();

    $enlace = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'id' => $otroUsuario->id,
            'hash' => sha1($otroUsuario->email),
        ]
    );

    $this->actingAs($usuario)
        ->get($enlace)
        ->assertForbidden();

    expect($usuario->fresh()->hasVerifiedEmail())->toBeFalse();
    expect($otroUsuario->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('cambiar el correo no impide seguir utilizando el sistema', function () {
    Notification::fake();

    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->patch('/settings/profile', [
            'name' => $usuario->name,
            'email' => 'nuevo@example.com',
        ])
        ->assertSessionHasNoErrors();

    $usuario->refresh();

    expect($usuario->email)->toBe('nuevo@example.com');
    expect($usuario->hasVerifiedEmail())->toBeFalse();

    $this->get('/citas')
        ->assertOk();
});
