<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;

/**
 * Envío de email de confirmación SIMULADO.
 *
 * No envía correo real: registra un NotificationLog y deja traza en el log de
 * Laravel. En un proyecto real se sustituiría por un Mailable + Mail::to(...).
 */
class MockEmailService
{
    public function sendReservationConfirmation(Reservation $reservation): NotificationLog
    {
        $enabled = (bool) config('motocross.mock.email', true);
        $user = $reservation->user;
        $motorbike = $reservation->motorbike;

        $message = sprintf(
            "Hola %s, tu reserva para el %s a las %s con la moto \"%s\" está confirmada. ".
            "Importe pagado: %.2f %s (%s).",
            $user->name,
            $reservation->reservation_date->format('d/m/Y'),
            $reservation->reservation_time,
            $motorbike?->name ?? '—',
            (float) $reservation->payment_amount,
            config('motocross.currency', 'EUR'),
            $reservation->payment_type === 'full' ? 'pago total' : 'señal del 20%'
        );

        $log = NotificationLog::create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'channel' => 'email',
            'recipient' => $user->email,
            'status' => $enabled ? 'mock_sent' : 'failed',
            'message' => $message,
        ]);

        Log::info('[MOCK EMAIL] Confirmación de reserva', [
            'reservation_id' => $reservation->id,
            'to' => $user->email,
            'message' => $message,
        ]);

        return $log;
    }
}
