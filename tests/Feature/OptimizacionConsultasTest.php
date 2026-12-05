<?php

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);
});

test('el dashboard muestra solamente cinco citas futuras', function () {
    $usuario = User::factory()->create();

    for ($i = 1; $i <= 10; $i++) {
        $usuario->citas()->create([
            'servicio_id' => $this->servicio->id,
            'fecha_hora' => now()->addDays($i)->setTime(10, 0),
            'estado' => 'pendiente',
        ]);
    }

    $this->actingAs($usuario)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('total', 10)
            ->has('proximas', 5)
        );
});

test('el dashboard excluye citas pasadas canceladas y de otros pacientes', function () {
    $usuario = User::factory()->create();
    $otroUsuario = User::factory()->create();

    $usuario->citas()->create([
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->addDays(2)->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $usuario->citas()->create([
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->subDay()->setTime(10, 0),
        'estado' => 'atendida',
    ]);

    $cancelada = $usuario->citas()->create([
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->addDays(3)->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $cancelada->delete();

    $otroUsuario->citas()->create([
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->addDays(4)->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $this->actingAs($usuario)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('total', 1)
            ->has('proximas', 1)
        );
});

test('eager loading recupera diez citas y sus servicios con dos consultas', function () {
    $usuario = User::factory()->create();

    for ($i = 1; $i <= 10; $i++) {
        $usuario->citas()->create([
            'servicio_id' => $this->servicio->id,
            'fecha_hora' => now()->addDays($i)->setTime(10, 0),
            'estado' => 'pendiente',
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $citas = Cita::with('servicio')->get();

        foreach ($citas as $cita) {
            expect($cita->servicio->nombre)
                ->toBe('Consulta general');
        }

        expect($citas)->toHaveCount(10);
        expect(DB::getQueryLog())->toHaveCount(2);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
});

test('el administrador reconoce servicios con citas canceladas', function () {
    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $paciente = User::factory()->create();

    $cita = $paciente->citas()->create([
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->addDays(2)->setTime(10, 0),
        'estado' => 'pendiente',
    ]);

    $cita->delete();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Index')
            ->has('servicios', 1)
            ->where('servicios.0.tiene_citas', true)
        );
});
