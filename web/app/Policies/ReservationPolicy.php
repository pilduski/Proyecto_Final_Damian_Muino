<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

/**
 * Un usuario normal solo puede ver/editar/borrar SUS reservas.
 * El administrador puede gestionar todas.
 */
class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }
}
