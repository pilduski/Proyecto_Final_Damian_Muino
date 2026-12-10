<?php

namespace App\Services;

use App\Models\Motorbike;
use App\Models\Reservation;
use Illuminate\Support\Carbon;

/**
 * Disponibilidad de un turno: motos libres, plazas y si está completo.
 * Lo usan /api/availability y el formulario de reserva.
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

        // Reservas activas en el turno.
        $slotReservations = Reservation::query()
            ->whereDate('reservation_date', $date)
            ->where('reservation_time', $time)
            ->when($ignoreReservationId, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->get(['id', 'motorbike_id']);

        $taken = $slotReservations->count();
        $bookedMotorbikeIds = $slotReservations->pluck('motorbike_id')->all();

        // Motos operativas sin reservar en el turno.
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

    /**
     * Ocupación de los fines de semana de aquí a max_advance_days, para el calendario.
     * Por cada día y turno: plazas ocupadas y libres. Las plazas libres no pasan de las
     * motos operativas, y los turnos que ya han pasado salen cerrados.
     *
     * @return array{max_per_slot: int, days: list<array{date: string, day_of_week: int, slots: list<array>}>}
     */
    public function calendar(): array
    {
        Reservation::releaseExpiredHolds();

        $maxPerSlot = (int) config('motocross.max_per_slot', 5);
        $capacity = min($maxPerSlot, Motorbike::operational()->count());
        $from = Carbon::today();
        $to = Carbon::today()->addDays((int) config('motocross.max_advance_days', 30));

        // Reservas activas por día y turno, en una sola consulta.
        $taken = Reservation::query()
            ->whereBetween('reservation_date', [$from->toDateString(), $to->toDateString()])
            ->get(['reservation_date', 'reservation_time'])
            ->countBy(fn ($r) => $r->reservation_date->toDateString().' '.$r->reservation_time);

        $days = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            if (! in_array($day->dayOfWeekIso, config('motocross.allowed_weekdays', [6, 7]), true)) {
                continue;
            }
            $slots = [];
            foreach (config('motocross.slot_times', []) as $time) {
                $count = $taken[$day->toDateString().' '.$time] ?? 0;
                $past = Carbon::parse($day->toDateString().' '.$time)->isPast();
                $free = $past ? 0 : max(0, $capacity - $count);
                $slots[] = [
                    'time' => $time,
                    'taken' => $count,
                    'free' => $free,
                    'is_full' => ! $past && $free === 0,
                    'is_past' => $past,
                ];
            }
            $days[] = ['date' => $day->toDateString(), 'day_of_week' => $day->dayOfWeekIso, 'slots' => $slots];
        }

        return ['max_per_slot' => $maxPerSlot, 'days' => $days];
    }
}
