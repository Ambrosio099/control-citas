<?php

namespace App\Policies;

use App\Models\Reporte;
use App\Models\User;

class ReportePolicy
{
    public function view(User $user, Reporte $reporte): bool
    {
        return $this->esPropietario($user, $reporte);
    }

    public function download(User $user, Reporte $reporte): bool
    {
        return $this->esPropietario($user, $reporte);
    }

    public function delete(User $user, Reporte $reporte): bool
    {
        return $this->esPropietario($user, $reporte);
    }

    private function esPropietario(
        User $user,
        Reporte $reporte
    ): bool {
        return $user->isPatient()
            && $user->hasVerifiedEmail()
            && $reporte->cita()
                ->where('user_id', $user->id)
                ->exists();
    }
}
