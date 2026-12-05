<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    public function run(): void
    {
        $servicios = [
            [
                'nombre' => 'Consulta general',
                'duracion_minutos' => 30,
                'precio' => 400,
            ],
            [
                'nombre' => 'Consulta de seguimiento',
                'duracion_minutos' => 30,
                'precio' => 300,
            ],
            [
                'nombre' => 'Revisión de resultados',
                'duracion_minutos' => 15,
                'precio' => 250,
            ],
            [
                'nombre' => 'Certificado médico',
                'duracion_minutos' => 15,
                'precio' => 200,
            ],
            [
                'nombre' => 'Toma de presión y glucosa',
                'duracion_minutos' => 15,
                'precio' => 100,
            ],
            [
                'nombre' => 'Consulta dental',
                'duracion_minutos' => 45,
                'precio' => 500,
            ],
            [
                'nombre' => 'Consulta nutricional',
                'duracion_minutos' => 60,
                'precio' => 600,
            ],
            [
                'nombre' => 'Consulta psicológica',
                'duracion_minutos' => 60,
                'precio' => 700,
            ],
        ];

        foreach ($servicios as $servicio) {
            Servicio::firstOrCreate(
                ['nombre' => $servicio['nombre']],
                [
                    'duracion_minutos' => $servicio['duracion_minutos'],
                    'precio' => $servicio['precio'],
                ]
            );
        }
    }
}
