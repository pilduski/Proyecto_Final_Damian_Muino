<?php

namespace App\Services;

use App\Models\Motorbike;
use App\Models\Reservation;
use Illuminate\Support\Carbon;

/**
 * Calcula la disponibilidad de un turno concreto: qué motos quedan libres,
 * cuántas plazas hay y si el turno está completo.
 *
 * Lo usan tanto el endpoint /api/availability como el formulario web de reserva.
 */
class AvailabilityService
{
    /**
     * @return array{
     *     date: string, time: string, weekday_valid: bool, time_valid: bool,
     *     max_per_slot: int, taken: int, free_slots: int, is_full: bool,
     *     available_motorbikes: \Illuminate\Support\Collection
     * }
     */
    public function forSlot(string $date, string $time, ?int $ignoreReservationId = null): array
    {
        // Las reservas que no se pagaron a tiempo dejan de ocupar plaza.
        Reservation::releaseExpiredHolds();

        $maxPerSlot = (int) config('motocross.max_per_slot', 5);

        $carbon = Carbon::parse($date);
        $weekdayValid = in_array($carbon->dayOfWeekIso, config('motocross.allowed_weekdays', [6, 7]), true);
        $timeValid = in_array($time, config('motocross.slot_times', []), true);

        // Reservas activas (no canceladas) ya existentes en este turno.
        $slotReservations = Reservation::query()
            ->whereDate('reservation_date', $date)
            ->where('reservation_time', $time)
            ->when($ignoreReservationId, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->get(['id', 'motorbike_id']);

        $taken = $slotReservations->count();
        $bookedMotorbikeIds = $slotReservations->pluck('motorbike_id')->all();

        // Motos operativas que no están ya reservadas en este turno.
        $availableMotorbikes = Motorbike::query()
            ->operational()
            ->whereNotIn('id', $bookedMotorbikeIds)
            ->orderBy('name')
            ->get();

        return [
            'date' => $date,
            'time' => $time,
            'weekday_valid' => $weekdayValid,
            'time_valid' => $timeValid,
            'max_per_slot' => $maxPerSlot,
            'taken' => $taken,
            'free_slots' => max(0, $maxPerSlot - $taken),
            'is_full' => $taken >= $maxPerSlot,
            'available_motorbikes' => $availableMotorbikes,
        ];
    }
}
