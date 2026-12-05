<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\User;

class CitaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPatient()
            && $user->hasVerifiedEmail();
    }

    public function view(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    public function create(User $user): bool
    {
        return $user->isPatient()
            && $user->hasVerifiedEmail();
    }

    public function update(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    public function delete(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    public function subirReporte(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    public function actualizarEstado(User $user, Cita $cita): bool
    {
        return $user->isDoctor()
            && $user->hasVerifiedEmail()
            && ! $cita->trashed()
            && $cita->servicio()
                ->where('medico_id', $user->id)
                ->exists();
    }

    public function restore(User $user, Cita $cita): bool
    {
        return false;
    }

    public function forceDelete(User $user, Cita $cita): bool
    {
        return false;
    }

    private function esPropietario(User $user, Cita $cita): bool
    {
        return $user->isPatient()
            && $user->hasVerifiedEmail()
            && ! $cita->trashed()
            && $cita->user_id === $user->id;
    }
}
