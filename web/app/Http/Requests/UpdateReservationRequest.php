<?php

namespace App\Http\Requests;

use App\Models\Reservation;

class UpdateReservationRequest extends ReservationRequest
{
    protected function ignoredReservation(): ?Reservation
    {
        // La reserva que se edita llega por route model binding ({reservation}).
        $reservation = $this->route('reservation');

        return $reservation instanceof Reservation ? $reservation : null;
    }
}
