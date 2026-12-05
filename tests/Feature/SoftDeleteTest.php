<?php

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);
});

function crearCitaSoftDelete(User $usuario, Servicio $servicio): Cita
{
    return $usuario->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDays(2)->setTime(10, 0),
        'estado' => 'pendiente',
        'notas' => 'Consulta de prueba',
    ]);
}

test('cancelar una cita conserva su historial', function () {
    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $this->actingAs($usuario)
        ->delete("/citas/{$cita->id}")
        ->assertRedirect();

    $this->assertSoftDeleted('citas', [
        'id' => $cita->id,
    ]);

    $historial = Cita::withTrashed()->findOrFail($cita->id);

    expect($historial->trashed())->toBeTrue()
        ->and($historial->user_id)->toBe($usuario->id)
        ->and($historial->notas)->toBe('Consulta de prueba');
});

test('las consultas normales excluyen citas canceladas', function () {
    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    expect(Cita::count())->toBe(0)
        ->and(Cita::withTrashed()->count())->toBe(1)
        ->and(Cita::onlyTrashed()->count())->toBe(1)
        ->and($usuario->citas()->count())->toBe(0)
        ->and($this->servicio->citas()->count())->toBe(0);
});

test('se puede reservar varias veces un horario cancelado', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    for ($i = 0; $i < 3; $i++) {
        $cita = crearCitaSoftDelete($usuario, $this->servicio);

        $this->delete("/citas/{$cita->id}")
            ->assertRedirect();
    }

    $this->post('/citas', [
        'servicio_id' => $this->servicio->id,
        'fecha_hora' => now()->addDays(2)
            ->setTime(10, 0)->format('Y-m-d H:i:s'),
    ])->assertRedirect('/citas')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('citas', 4);

    expect(Cita::count())->toBe(1)
        ->and(Cita::onlyTrashed()->count())->toBe(3);
});

test('no se puede consultar una cita cancelada', function () {
    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    $this->actingAs($usuario)
        ->get("/citas/{$cita->id}")
        ->assertNotFound();
});

test('no se puede editar una cita cancelada', function () {
    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    $this->actingAs($usuario)
        ->get("/citas/{$cita->id}/edit")
        ->assertNotFound();
});

test('no se puede actualizar una cita cancelada', function () {
    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    $this->actingAs($usuario)
        ->put("/citas/{$cita->id}", [
            'servicio_id' => $this->servicio->id,
            'fecha_hora' => now()->addDays(3)
                ->setTime(11, 0)->format('Y-m-d H:i:s'),
        ])->assertNotFound();
});

test('no se puede cancelar dos veces la misma cita', function () {
    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $this->actingAs($usuario)
        ->delete("/citas/{$cita->id}")
        ->assertRedirect();

    $this->delete("/citas/{$cita->id}")
        ->assertNotFound();

    $this->assertDatabaseCount('citas', 1);
});

test('no se pueden subir documentos a una cita cancelada', function () {
    Storage::fake('reportes');

    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    $this->actingAs($usuario)
        ->post("/citas/{$cita->id}/reportes", [
            'archivo' => UploadedFile::fake()
                ->create('documento.pdf', 100, 'application/pdf'),
        ])->assertNotFound();

    $this->assertDatabaseCount('reportes', 0);

    expect(Storage::disk('reportes')->allFiles())->toBeEmpty();
});

test('un medico no puede modificar una cita cancelada', function () {
    $medico = User::factory()->create();

    $medico->role = 'doctor';
    $medico->save();

    $this->servicio->medico()->associate($medico);
    $this->servicio->save();

    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    $this->actingAs($medico)
        ->patch("/medico/citas/{$cita->id}/estado", [
            'estado' => 'confirmada',
        ])->assertNotFound();

    expect(Cita::withTrashed()->findOrFail($cita->id)->estado)
        ->toBe('pendiente');
});

test('un administrador no puede cambiar la duracion si existe historial', function () {
    $admin = User::factory()->create();

    $admin->role = 'admin';
    $admin->save();

    $usuario = User::factory()->create();

    $cita = crearCitaSoftDelete($usuario, $this->servicio);

    $cita->delete();

    $this->actingAs($admin)
        ->put("/admin/servicios/{$this->servicio->id}", [
            'nombre' => $this->servicio->nombre,
            'duracion_minutos' => 60,
            'precio' => 400,
        ])->assertSessionHasErrors('duracion_minutos');

    expect($this->servicio->refresh()->duracion_minutos)
        ->toBe(30);
});
