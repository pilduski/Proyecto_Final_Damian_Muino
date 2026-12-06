<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;

/**
 * Envío de WhatsApp de confirmación SIMULADO.
 *
 * No usa la WhatsApp Business API real. Registra un NotificationLog y deja
 * traza en el log de Laravel. En un proyecto real se sustituiría por la
 * Meta WhatsApp Cloud API (ver docs/pasarela-pago-mock.md y docs/api.md).
 */
class MockWhatsAppService
{
    public function sendReservationConfirmation(Reservation $reservation): NotificationLog
    {
        $enabled = (bool) config('motocross.mock.whatsapp', true);
        $user = $reservation->user;
        $motorbike = $reservation->motorbike;

        // Si el usuario no tiene teléfono, marcamos el aviso como fallido.
        $recipient = $user->phone ?: 'sin-telefono';
        $hasPhone = (bool) $user->phone;

        $message = sprintf(
            "✅ Motos para disfrutar\nReserva confirmada: %s a las %s\nMoto: %s\nPagado: %.2f %s",
            $reservation->reservation_date->format('d/m/Y'),
            $reservation->reservation_time,
            $motorbike?->name ?? '—',
            (float) $reservation->payment_amount,
            config('motocross.currency', 'EUR')
        );

        $status = ($enabled && $hasPhone) ? 'mock_sent' : 'failed';

        $log = NotificationLog::create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'channel' => 'whatsapp',
            'recipient' => $recipient,
            'status' => $status,
            'message' => $message,
        ]);

        Log::info('[MOCK WHATSAPP] Confirmación de reserva', [
            'reservation_id' => $reservation->id,
            'to' => $recipient,
            'status' => $status,
        ]);

        return $log;
    }
}
