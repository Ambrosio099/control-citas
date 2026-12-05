<?php

use App\Models\Cita;
use App\Models\Reporte;
use App\Models\Servicio;
use App\Models\User;
use App\Services\ArchivoPrivadoService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('reportes');
});

function crearReporteIntegridad(Cita $cita): Reporte
{
    $nombre = Str::random(40).'.pdf';

    Storage::disk('reportes')->put(
        $nombre,
        'Documento de prueba'
    );

    return $cita->reportes()->create([
        'nombre_original' => 'documento.pdf',
        'nombre_archivo' => $nombre,
        'ruta' => $nombre,
        'tipo_mime' => 'application/pdf',
        'tamano' => 19,
    ]);
}

function crearCitaIntegridad(User $usuario): Cita
{
    $servicio = Servicio::create([
        'nombre' => 'Consulta '.Str::random(10),
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);

    return $usuario->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDays(2)->setTime(10, 0),
        'estado' => 'pendiente',
    ]);
}

test('registra una eliminacion pendiente dentro de una transaccion', function () {
    $ruta = Str::random(40).'.pdf';

    DB::transaction(function () use ($ruta) {
        app(ArchivoPrivadoService::class)
            ->registrarEliminacion($ruta);
    });

    $this->assertDatabaseHas('archivos_pendientes_eliminacion', [
        'ruta' => $ruta,
        'intentos' => 0,
    ]);
});

test('impide registrar eliminaciones fuera de una transaccion', function () {
    expect(fn () => app(ArchivoPrivadoService::class)
        ->registrarEliminacion(Str::random(40).'.pdf'))
        ->toThrow(LogicException::class);
});

test('no duplica eliminaciones pendientes', function () {
    $ruta = Str::random(40).'.pdf';

    DB::transaction(function () use ($ruta) {
        $servicio = app(ArchivoPrivadoService::class);

        $servicio->registrarEliminacion($ruta);
        $servicio->registrarEliminacion($ruta);
    });

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        1
    );
});

test('rechaza rutas privadas invalidas', function (string $ruta) {
    expect(fn () => DB::transaction(
        fn () => app(ArchivoPrivadoService::class)
            ->registrarEliminacion($ruta)
    ))->toThrow(LogicException::class);

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        0
    );
})->with([
    '../database.sqlite',
    '../../.env',
    'documento.pdf',
    'carpeta/documento.pdf',
    str_repeat('a', 40).'.exe',
]);

test('impide eliminar archivos fisicos dentro de una transaccion', function () {
    $ruta = Str::random(40).'.pdf';

    Storage::disk('reportes')->put($ruta, 'Prueba');

    expect(fn () => DB::transaction(
        fn () => app(ArchivoPrivadoService::class)
            ->procesarEliminacion($ruta)
    ))->toThrow(LogicException::class);

    Storage::disk('reportes')->assertExists($ruta);
});

test('conserva el reporte y el archivo si ocurre un rollback', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaIntegridad($usuario);
    $reporte = crearReporteIntegridad($cita);

    expect(fn () => DB::transaction(function () use ($reporte) {
        app(ArchivoPrivadoService::class)
            ->eliminarReporte($reporte);

        throw new RuntimeException('Fallo simulado');
    }))->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('reportes', [
        'id' => $reporte->id,
    ]);

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        0
    );

    Storage::disk('reportes')->assertExists($reporte->ruta);
});

test('elimina el archivo despues de confirmar la transaccion', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaIntegridad($usuario);
    $reporte = crearReporteIntegridad($cita);

    $ruta = $reporte->ruta;
    $servicio = app(ArchivoPrivadoService::class);

    DB::transaction(function () use ($servicio, $reporte) {
        $servicio->eliminarReporte($reporte);
    });

    Storage::disk('reportes')->assertExists($ruta);

    expect($servicio->procesarEliminacion($ruta))->toBeTrue();

    Storage::disk('reportes')->assertMissing($ruta);

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        0
    );
});

test('permite reintentar una eliminacion ya completada', function () {
    $ruta = Str::random(40).'.pdf';

    $servicio = app(ArchivoPrivadoService::class);

    DB::transaction(function () use ($servicio, $ruta) {
        $servicio->registrarEliminacion($ruta);
    });

    expect($servicio->procesarEliminacion($ruta))->toBeTrue();
    expect($servicio->procesarEliminacion($ruta))->toBeTrue();

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        0
    );
});

test('no elimina archivos que conservan un reporte asociado', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaIntegridad($usuario);
    $reporte = crearReporteIntegridad($cita);

    $servicio = app(ArchivoPrivadoService::class);

    DB::transaction(function () use ($servicio, $reporte) {
        $servicio->registrarEliminacion($reporte->ruta);
    });

    expect(
        $servicio->procesarEliminacion($reporte->ruta)
    )->toBeFalse();

    Storage::disk('reportes')->assertExists($reporte->ruta);

    $this->assertDatabaseHas('archivos_pendientes_eliminacion', [
        'ruta' => $reporte->ruta,
        'intentos' => 1,
    ]);
});

test('conserva la eliminacion pendiente si falla el almacenamiento', function () {
    $ruta = Str::random(40).'.pdf';

    $servicio = app(ArchivoPrivadoService::class);

    DB::transaction(function () use ($servicio, $ruta) {
        $servicio->registrarEliminacion($ruta);
    });

    Storage::shouldReceive('disk')
        ->once()
        ->with('reportes')
        ->andThrow(new RuntimeException('Fallo simulado'));

    expect($servicio->procesarEliminacion($ruta))->toBeFalse();

    $this->assertDatabaseHas('archivos_pendientes_eliminacion', [
        'ruta' => $ruta,
        'intentos' => 1,
    ]);
});

test('el comando procesa eliminaciones pendientes', function () {
    $ruta = Str::random(40).'.pdf';

    Storage::disk('reportes')->put($ruta, 'Prueba');

    DB::transaction(function () use ($ruta) {
        app(ArchivoPrivadoService::class)
            ->registrarEliminacion($ruta);
    });

    $this->artisan('reportes:procesar-pendientes')
        ->assertExitCode(0);

    Storage::disk('reportes')->assertMissing($ruta);

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        0
    );
});

test('la auditoria reconoce un almacenamiento consistente', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaIntegridad($usuario);

    crearReporteIntegridad($cita);

    $this->artisan('reportes:auditar')
        ->expectsOutput('No se detectaron inconsistencias.')
        ->assertExitCode(0);
});

test('la auditoria detecta archivos huerfanos sin eliminarlos', function () {
    $ruta = Str::random(40).'.pdf';

    Storage::disk('reportes')->put($ruta, 'Prueba');

    $this->artisan('reportes:auditar')
        ->expectsOutput('Se detectaron inconsistencias.')
        ->assertExitCode(1);

    Storage::disk('reportes')->assertExists($ruta);
});

test('la auditoria detecta archivos faltantes', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaIntegridad($usuario);
    $reporte = crearReporteIntegridad($cita);

    Storage::disk('reportes')->delete($reporte->ruta);

    $this->artisan('reportes:auditar')
        ->expectsOutput('Se detectaron inconsistencias.')
        ->assertExitCode(1);

    $this->assertDatabaseHas('reportes', [
        'id' => $reporte->id,
    ]);
});

test('eliminar una cuenta elimina sus documentos activos y cancelados', function () {
    $usuario = User::factory()->create();
    $otroUsuario = User::factory()->create();

    $citaActiva = crearCitaIntegridad($usuario);
    $citaCancelada = crearCitaIntegridad($usuario);
    $otraCita = crearCitaIntegridad($otroUsuario);

    $reporteActivo = crearReporteIntegridad($citaActiva);
    $reporteCancelado = crearReporteIntegridad($citaCancelada);
    $otroReporte = crearReporteIntegridad($otraCita);

    $citaCancelada->delete();

    test('limpia el archivo si falla el registro del reporte', function () {
        $usuario = User::factory()->create();
        $cita = crearCitaIntegridad($usuario);

        $archivo = UploadedFile::fake()
            ->create('documento.pdf', 100, 'application/pdf');

        Reporte::creating(function () {
            throw new RuntimeException('Fallo simulado al registrar reporte');
        });

        $this->actingAs($usuario)
            ->post("/citas/{$cita->id}/reportes", [
                'archivo' => $archivo,
            ])
            ->assertStatus(500);

        $this->assertDatabaseCount('reportes', 0);

        $this->assertDatabaseCount(
            'archivos_pendientes_eliminacion',
            0
        );

        expect(Storage::disk('reportes')->allFiles())
            ->toBeEmpty();
    });

    test('una subida conserva los documentos previamente almacenados', function () {
        $usuario = User::factory()->create();
        $cita = crearCitaIntegridad($usuario);

        $reporteAnterior = crearReporteIntegridad($cita);

        $contenidoAnterior = Storage::disk('reportes')
            ->get($reporteAnterior->ruta);

        $archivo = UploadedFile::fake()
            ->create('nuevo.pdf', 100, 'application/pdf');

        $this->actingAs($usuario)
            ->post("/citas/{$cita->id}/reportes", [
                'archivo' => $archivo,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseCount('reportes', 2);

        expect(Storage::disk('reportes')->allFiles())
            ->toHaveCount(2);

        expect(Storage::disk('reportes')->get($reporteAnterior->ruta))
            ->toBe($contenidoAnterior);

        $this->assertDatabaseCount(
            'archivos_pendientes_eliminacion',
            0
        );
    });

    test('recupera una eliminacion pendiente despues de un fallo', function () {
        $ruta = Str::random(40).'.pdf';

        $disco = Storage::disk('reportes');

        $disco->put($ruta, 'Documento de prueba');

        $servicio = app(ArchivoPrivadoService::class);

        DB::transaction(function () use ($servicio, $ruta) {
            $servicio->registrarEliminacion($ruta);
        });

        Storage::shouldReceive('disk')
            ->once()
            ->with('reportes')
            ->andThrow(new RuntimeException('Fallo simulado'));

        Storage::shouldReceive('disk')
            ->once()
            ->with('reportes')
            ->andReturn($disco);

        expect($servicio->procesarEliminacion($ruta))
            ->toBeFalse();

        $disco->assertExists($ruta);

        $this->assertDatabaseHas('archivos_pendientes_eliminacion', [
            'ruta' => $ruta,
            'intentos' => 1,
        ]);

        expect($servicio->procesarEliminacion($ruta))
            ->toBeTrue();

        $disco->assertMissing($ruta);

        $this->assertDatabaseMissing('archivos_pendientes_eliminacion', [
            'ruta' => $ruta,
        ]);
    });

    $this->actingAs($usuario)
        ->delete('/settings/profile', [
            'password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();

    $this->assertDatabaseMissing('users', [
        'id' => $usuario->id,
    ]);

    $this->assertDatabaseMissing('reportes', [
        'id' => $reporteActivo->id,
    ]);

    $this->assertDatabaseMissing('reportes', [
        'id' => $reporteCancelado->id,
    ]);

    Storage::disk('reportes')
        ->assertMissing($reporteActivo->ruta);

    Storage::disk('reportes')
        ->assertMissing($reporteCancelado->ruta);

    Storage::disk('reportes')
        ->assertExists($otroReporte->ruta);

    $this->assertDatabaseHas('reportes', [
        'id' => $otroReporte->id,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $otroUsuario->id,
    ]);

    $this->assertDatabaseCount(
        'archivos_pendientes_eliminacion',
        0
    );
});
