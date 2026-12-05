<?php

namespace Database\Seeders;

use App\Models\Especialidad;
use Illuminate\Database\Seeder;

class EspecialidadSeeder extends Seeder
{
    public function run(): void
    {
        $especialidades = [
            'Medicina general',
            'Medicina preventiva',
            'Odontología',
            'Ortodoncia',
            'Nutrición',
            'Psicología',
            'Dermatología',
            'Pediatría',
            'Cardiología',
            'Medicina interna',
        ];

        foreach ($especialidades as $nombre) {
            Especialidad::firstOrCreate([
                'nombre' => $nombre,
            ]);
        }
    }
}
