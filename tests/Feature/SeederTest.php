<?php

use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\ServicioSeeder;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// 1. Generar el catálogo inicial de servicios.
test('el seeder genera los servicios iniciales', function () {
    $this->seed(ServicioSeeder::class);

    expect(Servicio::count())->toBe(8);

    $this->assertDatabaseHas('servicios', [
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);
});

// 2. Evitar servicios duplicados.
test('el seeder no duplica servicios', function () {
    $this->seed(ServicioSeeder::class);
    $this->seed(ServicioSeeder::class);

    expect(Servicio::count())->toBe(8);
});

// 3. Conservar los precios y duraciones existentes.
test('el seeder conserva los servicios existentes', function () {
    Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 45,
        'precio' => 550,
    ]);

    $this->seed(ServicioSeeder::class);

    $this->assertDatabaseHas('servicios', [
        'nombre' => 'Consulta general',
        'duracion_minutos' => 45,
        'precio' => 550,
    ]);

    expect(Servicio::count())->toBe(8);
});

// 4. Comprobar las duraciones de los servicios.
test('los servicios iniciales respetan los intervalos', function () {
    $this->seed(ServicioSeeder::class);

    foreach (Servicio::all() as $servicio) {
        expect($servicio->duracion_minutos % 15)
            ->toBe(0);
    }
});

// 5. Generar los tres perfiles de usuario.
test('el seeder genera los tres perfiles de usuario', function () {
    $this->seed(UsuarioSeeder::class);

    $this->assertDatabaseHas('users', [
        'email' => 'paciente@demo.test',
        'role' => 'patient',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'medico@demo.test',
        'role' => 'doctor',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'admin@demo.test',
        'role' => 'admin',
    ]);

    expect(User::count())->toBe(3);
});

// 6. Evitar usuarios duplicados.
test('el seeder no duplica usuarios', function () {
    $this->seed(UsuarioSeeder::class);
    $this->seed(UsuarioSeeder::class);

    expect(User::count())->toBe(3);
});

// 7. Conservar las contraseñas existentes.
test('el seeder conserva las contrasenas existentes', function () {
    $this->seed(UsuarioSeeder::class);

    $usuario = User::where('email', 'admin@demo.test')
        ->firstOrFail();

    $passwordOriginal = $usuario->password;

    $this->seed(UsuarioSeeder::class);

    expect($usuario->refresh()->password)
        ->toBe($passwordOriginal);
});

// 8. No modificar usuarios previamente registrados.
test('el seeder conserva los usuarios existentes', function () {
    $usuario = User::factory()->create([
        'name' => 'Paciente existente',
        'email' => 'admin@demo.test',
        'role' => 'patient',
    ]);

    $passwordOriginal = $usuario->password;

    $this->seed(UsuarioSeeder::class);

    $usuario->refresh();

    expect($usuario->role)->toBe('patient');
    expect($usuario->name)->toBe('Paciente existente');
    expect($usuario->password)->toBe($passwordOriginal);
});

// 9. No generar usuarios de prueba en producción.
test('el seeder no genera usuarios en produccion', function () {
    $ambienteOriginal = app()->environment();

    app()->instance('env', 'production');

    try {
        (new UsuarioSeeder)->run();

        expect(User::count())->toBe(0);
    } finally {
        app()->instance('env', $ambienteOriginal);
    }
});

// 10. Ejecutar correctamente el Seeder principal.
test('el seeder principal genera los datos iniciales', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Servicio::count())->toBe(8);
    expect(User::count())->toBe(3);

    $this->assertDatabaseCount('citas', 0);
});
