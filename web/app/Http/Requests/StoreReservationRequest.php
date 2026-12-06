<?php

namespace App\Http\Requests;

use App\Models\Reservation;

class StoreReservationRequest extends ReservationRequest
{
    protected function ignoredReservation(): ?Reservation
    {
        return null; // al crear no se excluye ninguna reserva
    }
}
