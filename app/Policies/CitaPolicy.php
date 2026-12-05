<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\User;

class CitaPolicy
{
    // Permitir consultar el listado de citas.
    public function viewAny(User $user): bool
    {
        return $user->isPatient();
    }

    // Permitir consultar una cita propia.
    public function view(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    // Permitir agendar citas.
    public function create(User $user): bool
    {
        return $user->isPatient();
    }

    // Permitir editar una cita propia.
    public function update(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    // Permitir cancelar una cita propia.
    public function delete(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    // Permitir subir documentos a una cita propia.
    public function subirReporte(User $user, Cita $cita): bool
    {
        return $this->esPropietario($user, $cita);
    }

    // Solamente el medico asignado puede actualizar el estado.
    public function actualizarEstado(User $user, Cita $cita): bool
    {
        return $user->isDoctor()
            && ! $cita->trashed()
            && $cita->servicio()
                ->where('medico_id', $user->id)
                ->exists();
    }

    // Impedir la restauracion de citas canceladas.
    public function restore(User $user, Cita $cita): bool
    {
        return false;
    }

    // Impedir la eliminacion definitiva.
    public function forceDelete(User $user, Cita $cita): bool
    {
        return false;
    }

    // Comprobar el rol, la propiedad y el estado de la cita.
    private function esPropietario(User $user, Cita $cita): bool
    {
        return $user->isPatient()
            && ! $cita->trashed()
            && $cita->user_id === $user->id;
    }
}
