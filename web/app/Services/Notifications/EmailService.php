<?php

namespace App\Services\Notifications;

use App\Mail\ReservationConfirmed;
use App\Models\NotificationLog;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Email de confirmación de reserva, enviado con el correo de exileware.com
 * (Postfix del servidor, firmado con DKIM). Cada envío queda en notification_logs.
 * Si el envío falla, la reserva no se pierde: queda registrado como "failed".
 */
class EmailService
{
    public function sendReservationConfirmation(Reservation $reservation): NotificationLog
    {
        $user = $reservation->user;
        $reservation->loadMissing('motorbike');
        $status = 'failed';

        if (config('motocross.mock.email', true)) {
            try {
                Mail::to($user->email, $user->name)->send(new ReservationConfirmed($reservation));
                $status = 'sent';
            } catch (\Throwable $e) {
                Log::error('[EMAIL] No se pudo enviar la confirmación', ['reservation_id' => $reservation->id, 'error' => $e->getMessage()]);
            }
        }

        return NotificationLog::create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'channel' => 'email',
            'recipient' => $user->email,
            'status' => $status,
            'message' => sprintf('Confirmación de reserva del %s a las %s (moto %s).',
                $reservation->reservation_date->format('d/m/Y'),
                $reservation->reservation_time,
                $reservation->motorbike?->name ?? '—'),
        ]);
    }
}
