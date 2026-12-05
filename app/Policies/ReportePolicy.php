<?php

namespace App\Policies;

use App\Models\Reporte;
use App\Models\User;

class ReportePolicy
{
    // Permitir consultar un documento propio.
    public function view(User $user, Reporte $reporte): bool
    {
        return $this->esPropietario($user, $reporte);
    }

    // Permitir descargar un documento propio.
    public function download(User $user, Reporte $reporte): bool
    {
        return $this->esPropietario($user, $reporte);
    }

    // Permitir eliminar un documento propio.
    public function delete(User $user, Reporte $reporte): bool
    {
        return $this->esPropietario($user, $reporte);
    }

    // Comprobar que el documento pertenece al paciente.
    private function esPropietario(
        User $user,
        Reporte $reporte
    ): bool {
        return $user->isPatient()
            && $reporte->cita()
                ->where('user_id', $user->id)
                ->exists();
    }
}
