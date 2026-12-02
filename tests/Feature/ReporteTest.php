<?php

use App\Models\Cita;
use App\Models\Reporte;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('reportes');
});

// Función auxiliar para crear citas de prueba
function crearCitaParaReporte(User $usuario): Cita
{
    $servicio = Servicio::create([
        'nombre' => 'Consulta general',
        'duracion_minutos' => 30,
        'precio' => 400,
    ]);

    return $usuario->citas()->create([
        'servicio_id' => $servicio->id,
        'fecha_hora' => now()->addDay()->setTime(10, 0),
        'estado' => 'pendiente',
        'notas' => 'Cita de prueba',
    ]);
}

// PRUEBA 1
test('permite subir un documento a una cita propia', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);

    $archivo = UploadedFile::fake()->create(
        'resultados.pdf',
        100,
        'application/pdf'
    );

    $this->actingAs($usuario)
        ->post("/citas/{$cita->id}/reportes", [
            'archivo' => $archivo,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('reportes', [
        'cita_id' => $cita->id,
        'nombre_original' => 'resultados.pdf',
    ]);

    $reporte = Reporte::firstOrFail();

    Storage::disk('reportes')->assertExists($reporte->ruta);
});

// PRUEBA 2
test('impide subir documentos a citas de otro paciente', function () {
    $propietario = User::factory()->create();
    $otroPaciente = User::factory()->create();

    $cita = crearCitaParaReporte($propietario);

    $archivo = UploadedFile::fake()->create(
        'documento.pdf',
        100,
        'application/pdf'
    );

    $this->actingAs($otroPaciente)
        ->post("/citas/{$cita->id}/reportes", [
            'archivo' => $archivo,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('reportes', 0);

    expect(Storage::disk('reportes')->allFiles())
        ->toBeEmpty();
});

// PRUEBA 3
test('rechaza archivos con formatos no permitidos', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);

    $archivo = UploadedFile::fake()->create(
        'documento.txt',
        10,
        'text/plain'
    );

    $this->actingAs($usuario)
        ->post("/citas/{$cita->id}/reportes", [
            'archivo' => $archivo,
        ])
        ->assertSessionHasErrors('archivo');

    $this->assertDatabaseCount('reportes', 0);

    expect(Storage::disk('reportes')->allFiles())
        ->toBeEmpty();
});

// PRUEBA 4
test('rechaza documentos mayores a cinco MiB', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);

    $archivo = UploadedFile::fake()->create(
        'documento.pdf',
        6000,
        'application/pdf'
    );

    $this->actingAs($usuario)
        ->post("/citas/{$cita->id}/reportes", [
            'archivo' => $archivo,
        ])
        ->assertSessionHasErrors('archivo');

    $this->assertDatabaseCount('reportes', 0);

    expect(Storage::disk('reportes')->allFiles())
        ->toBeEmpty();
});

// PRUEBA 5
test('genera nombres alfanumericos diferentes para los documentos', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);

    for ($i = 0; $i < 2; $i++) {
        $archivo = UploadedFile::fake()->create(
            'resultados.pdf',
            100,
            'application/pdf'
        );

        $this->actingAs($usuario)
            ->post("/citas/{$cita->id}/reportes", [
                'archivo' => $archivo,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    $this->assertDatabaseCount('reportes', 2);

    $reportes = Reporte::all();

    expect($reportes[0]->nombre_archivo)
        ->not->toBe($reportes[1]->nombre_archivo);

    foreach ($reportes as $reporte) {
        expect($reporte->nombre_archivo)
            ->toMatch('/^[a-zA-Z0-9]{40}\.pdf$/');

        expect($reporte->nombre_original)
            ->toBe('resultados.pdf');

        Storage::disk('reportes')
            ->assertExists($reporte->ruta);
    }

    function crearReporteDePrueba(Cita $cita): Reporte
    {
        $nombre = Str::random(40).'.pdf';

        Storage::disk('reportes')->put(
            $nombre,
            'Contenido de prueba'
        );

        return $cita->reportes()->create([
            'nombre_original' => 'resultados.pdf',
            'nombre_archivo' => $nombre,
            'ruta' => $nombre,
            'tipo_mime' => 'application/pdf',
            'tamano' => 19,
        ]);
    }

    // PRUEBA 6
    test('permite descargar un documento propio', function () {
        $usuario = User::factory()->create();
        $cita = crearCitaParaReporte($usuario);
        $reporte = crearReporteDePrueba($cita);

        $this->actingAs($usuario)
            ->get("/reportes/{$reporte->id}/download")
            ->assertOk()
            ->assertDownload('resultados.pdf');
    });

    // PRUEBA 7
    test('impide descargar documentos de otro paciente', function () {
        $propietario = User::factory()->create();
        $otroPaciente = User::factory()->create();

        $cita = crearCitaParaReporte($propietario);
        $reporte = crearReporteDePrueba($cita);

        $this->actingAs($otroPaciente)
            ->get("/reportes/{$reporte->id}/download")
            ->assertForbidden();
    });

    // PRUEBA 8
    test('impide descargar documentos sin iniciar sesion', function () {
        $usuario = User::factory()->create();
        $cita = crearCitaParaReporte($usuario);
        $reporte = crearReporteDePrueba($cita);

        $this->get("/reportes/{$reporte->id}/download")
            ->assertRedirect('/login');
    });

    // PRUEBA 9
    test('devuelve error 404 cuando el archivo fisico no existe', function () {
        $usuario = User::factory()->create();
        $cita = crearCitaParaReporte($usuario);
        $reporte = crearReporteDePrueba($cita);

        Storage::disk('reportes')->delete($reporte->ruta);

        $this->actingAs($usuario)
            ->get("/reportes/{$reporte->id}/download")
            ->assertNotFound();
    });

});

// PRUEBA 10
test('permite eliminar un documento propio', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);
    $reporte = crearReporteDePrueba($cita);

    $this->actingAs($usuario)
        ->delete("/reportes/{$reporte->id}")
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('reportes', [
        'id' => $reporte->id,
    ]);

    Storage::disk('reportes')
        ->assertMissing($reporte->ruta);
});

// PRUEBA 11
test('impide eliminar documentos de otro paciente', function () {
    $propietario = User::factory()->create();
    $otroPaciente = User::factory()->create();

    $cita = crearCitaParaReporte($propietario);
    $reporte = crearReporteDePrueba($cita);

    $this->actingAs($otroPaciente)
        ->delete("/reportes/{$reporte->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('reportes', [
        'id' => $reporte->id,
    ]);

    Storage::disk('reportes')
        ->assertExists($reporte->ruta);
});

// PRUEBA 12
test('elimina todos los documentos al cancelar una cita', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);

    $reporte1 = crearReporteDePrueba($cita);
    $reporte2 = crearReporteDePrueba($cita);

    $this->actingAs($usuario)
        ->delete("/citas/{$cita->id}")
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('citas', [
        'id' => $cita->id,
    ]);

    $this->assertDatabaseCount('reportes', 0);

    Storage::disk('reportes')
        ->assertMissing($reporte1->ruta);

    Storage::disk('reportes')
        ->assertMissing($reporte2->ruta);
});

// PRUEBA 13
test('cancelar una cita no elimina documentos de otras citas', function () {
    $usuario = User::factory()->create();
    $otroPaciente = User::factory()->create();

    $cita1 = crearCitaParaReporte($usuario);

    $cita2 = $otroPaciente->citas()->create([
        'servicio_id' => $cita1->servicio_id,
        'fecha_hora' => now()->addDay()->setTime(11, 0),
        'estado' => 'pendiente',
        'notas' => 'Otra cita de prueba',
    ]);

    $reporte1 = crearReporteDePrueba($cita1);
    $reporte2 = crearReporteDePrueba($cita2);

    $this->actingAs($usuario)
        ->delete("/citas/{$cita1->id}")
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('citas', [
        'id' => $cita1->id,
    ]);

    $this->assertDatabaseMissing('reportes', [
        'id' => $reporte1->id,
    ]);

    Storage::disk('reportes')
        ->assertMissing($reporte1->ruta);

    $this->assertDatabaseHas('citas', [
        'id' => $cita2->id,
    ]);

    $this->assertDatabaseHas('reportes', [
        'id' => $reporte2->id,
    ]);

    Storage::disk('reportes')
        ->assertExists($reporte2->ruta);
});

// PRUEBA 6
test('permite descargar un documento propio', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);
    $reporte = crearReporteDePrueba($cita);

    $this->actingAs($usuario)
        ->get("/reportes/{$reporte->id}/download")
        ->assertOk()
        ->assertDownload('resultados.pdf');
});

// PRUEBA 7
test('impide descargar documentos de otro paciente', function () {
    $propietario = User::factory()->create();
    $otroPaciente = User::factory()->create();

    $cita = crearCitaParaReporte($propietario);
    $reporte = crearReporteDePrueba($cita);

    $this->actingAs($otroPaciente)
        ->get("/reportes/{$reporte->id}/download")
        ->assertForbidden();
});

// PRUEBA 8
test('impide descargar documentos sin iniciar sesion', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);
    $reporte = crearReporteDePrueba($cita);

    $this->get("/reportes/{$reporte->id}/download")
        ->assertRedirect('/login');
});

// PRUEBA 9
test('devuelve error 404 cuando el archivo fisico no existe', function () {
    $usuario = User::factory()->create();
    $cita = crearCitaParaReporte($usuario);
    $reporte = crearReporteDePrueba($cita);

    Storage::disk('reportes')->delete($reporte->ruta);

    $this->actingAs($usuario)
        ->get("/reportes/{$reporte->id}/download")
        ->assertNotFound();
});
