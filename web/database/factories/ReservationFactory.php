<?php

namespace Database\Factories;

use App\Models\Motorbike;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reservation>
 */
class ReservationFactory extends Factory
{
    public function definition(): array
    {
        $paymentType = fake()->randomElement(['deposit', 'full']);
        $total = round((float) config('motocross.price', 50.00), 2);
        $amount = $paymentType === 'full'
            ? $total
            : round($total * (int) config('motocross.deposit_percent', 20) / 100, 2);

        return [
            'user_id' => User::factory(),
            'motorbike_id' => Motorbike::factory(),
            'reservation_date' => $this->nextWeekend()->toDateString(),
            'reservation_time' => fake()->randomElement(config('motocross.slot_times', ['10:00'])),
            'comments' => fake()->boolean(40) ? fake()->sentence() : null,
            'payment_type' => $paymentType,
            'payment_status' => 'mock_paid',
            'payment_amount' => $amount,
            'total_price' => $total,
            'confirmation_email_sent' => true,
            'confirmation_whatsapp_sent' => true,
        ];
    }

    /** Reserva en un turno futuro concreto (fecha/hora dados). */
    public function onSlot(string $date, string $time): static
    {
        return $this->state(fn () => [
            'reservation_date' => $date,
            'reservation_time' => $time,
        ]);
    }

    /** Reserva pasada (para comprobar que NO se muestra entre las futuras). */
    public function past(): static
    {
        return $this->state(fn () => [
            'reservation_date' => $this->previousWeekend()->toDateString(),
        ]);
    }

    private function nextWeekend(): Carbon
    {
        $date = Carbon::today()->addDays(fake()->numberBetween(1, 25));
        while (! in_array($date->dayOfWeekIso, config('motocross.allowed_weekdays', [6, 7]), true)) {
            $date->addDay();
        }

        return $date;
    }

    private function previousWeekend(): Carbon
    {
        $date = Carbon::today()->subDays(fake()->numberBetween(7, 30));
        while (! in_array($date->dayOfWeekIso, config('motocross.allowed_weekdays', [6, 7]), true)) {
            $date->subDay();
        }

        return $date;
    }
}
