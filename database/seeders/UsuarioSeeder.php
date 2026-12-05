<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $usuarios = [
            [
                'name' => 'Paciente de demostración',
                'email' => 'paciente@demo.test',
                'role' => 'patient',
            ],
            [
                'name' => 'Médico de demostración',
                'email' => 'medico@demo.test',
                'role' => 'doctor',
            ],
            [
                'name' => 'Administrador de demostración',
                'email' => 'admin@demo.test',
                'role' => 'admin',
            ],
        ];

        foreach ($usuarios as $datos) {
            if (User::where('email', $datos['email'])->exists()) {
                continue;
            }

            $usuario = new User;
            $usuario->name = $datos['name'];
            $usuario->email = $datos['email'];
            $usuario->password = Str::random(32);
            $usuario->role = $datos['role'];
            $usuario->email_verified_at = Carbon::now();
            $usuario->save();
        }
    }
}
