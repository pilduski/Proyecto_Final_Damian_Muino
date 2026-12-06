<?php

namespace Database\Seeders;

use App\Models\Motorbike;
use App\Models\NotificationLog;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotente: si ya hay reservas, no volvemos a crear ejemplos.
        if (Reservation::exists()) {
            return;
        }

        $users = User::where('role', 'user')->orderBy('id')->get()->values();
        $motorbikes = Motorbike::operational()->orderBy('id')->get()->values();

        if ($users->isEmpty() || $motorbikes->count() < 4) {
            return;
        }

        // Próximos fin de semana (estrictamente posteriores a hoy).
        $saturday = Carbon::today()->next(Carbon::SATURDAY);
        $sunday = Carbon::today()->next(Carbon::SUNDAY);
        $nextSaturday = $saturday->copy()->addWeek();

        // Reservas FUTURAS. Mismo turno (sábado 10:00) con dos pilotos y motos
        // distintas para demostrar el aforo. Tres turnos distintos en total.
        $this->make($users[0], $motorbikes[0], $saturday, '10:00', 'deposit');
        $this->make($users[1 % $users->count()], $motorbikes[1], $saturday, '10:00', 'full');
        $this->make($users[0], $motorbikes[2], $saturday, '11:00', 'full');
        $this->make($users[2 % $users->count()], $motorbikes[3], $sunday, '12:00', 'deposit');
        $this->make($users[1 % $users->count()], $motorbikes[0], $nextSaturday, '10:00', 'deposit');

        // Reserva PASADA (no debe aparecer en "reservas futuras").
        $lastSaturday = Carbon::today()->previous(Carbon::SATURDAY);
        $this->make($users[0], $motorbikes[0], $lastSaturday, '11:00', 'full', past: true);
    }

    private function make(User $user, Motorbike $motorbike, Carbon $date, string $time, string $type, bool $past = false): void
    {
        $total = round((float) config('motocross.price', 50.00), 2);
        $amount = $type === 'full'
            ? $total
            : round($total * (int) config('motocross.deposit_percent', 20) / 100, 2);

        $reservation = Reservation::create([
            'user_id' => $user->id,
            'motorbike_id' => $motorbike->id,
            'reservation_date' => $date->toDateString(),
            'reservation_time' => $time,
            'comments' => $past ? 'Reserva de ejemplo ya realizada.' : null,
            'payment_type' => $type,
            'payment_status' => 'mock_paid',
            'payment_amount' => $amount,
            'total_price' => $total,
            'confirmation_email_sent' => true,
            'confirmation_whatsapp_sent' => true,
        ]);

        // Pago simulado asociado.
        $reservation->payments()->create([
            'provider' => 'mock',
            'payment_type' => $type,
            'amount' => $amount,
            'currency' => config('motocross.currency', 'EUR'),
            'status' => 'mock_paid',
            'transaction_reference' => 'MOCK-'.strtoupper(Str::random(8)),
            'raw_response' => ['provider' => 'mock', 'status' => 'succeeded', 'livemode' => false],
        ]);

        // Avisos simulados (email + WhatsApp).
        NotificationLog::create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'channel' => 'email',
            'recipient' => $user->email,
            'status' => 'mock_sent',
            'message' => "Confirmación de reserva del {$date->format('d/m/Y')} a las {$time}.",
        ]);

        NotificationLog::create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'channel' => 'whatsapp',
            'recipient' => $user->phone ?? 'sin-telefono',
            'status' => $user->phone ? 'mock_sent' : 'failed',
            'message' => "Confirmación de reserva del {$date->format('d/m/Y')} a las {$time}.",
        ]);
    }
}
