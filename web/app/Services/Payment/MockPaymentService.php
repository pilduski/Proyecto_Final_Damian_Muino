<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Str;

/**
 * Pasarela de pago SIMULADA.
 *
 * No mueve dinero real ni habla con Stripe/PayPal. Genera una referencia de
 * transacción ficticia (MOCK-XXXXXXXX) y guarda un registro Payment con una
 * "raw_response" en JSON parecida a la que devolvería una pasarela real.
 *
 * La arquitectura está pensada para poder sustituir esta clase por una
 * integración real (Stripe PaymentIntent, PayPal Orders, etc.) sin tocar el
 * ReservationService. Ver docs/pasarela-pago-mock.md.
 */
class MockPaymentService
{
    /**
     * "Cobra" el importe de una reserva y devuelve el Payment registrado.
     *
     * @param  'deposit'|'full'  $paymentType
     */
    public function charge(Reservation $reservation, float $amount, string $paymentType): Payment
    {
        $enabled = (bool) config('motocross.mock.payment', true);
        $currency = config('motocross.currency', 'EUR');
        $reference = 'MOCK-'.strtoupper(Str::random(8));

        // Estado final del pago simulado.
        $status = $enabled ? 'mock_paid' : 'pending';

        $rawResponse = [
            'provider' => 'mock',
            'object' => 'payment_intent',
            'id' => $reference,
            'amount' => (int) round($amount * 100), // céntimos, como hacen las pasarelas reales
            'currency' => strtolower($currency),
            'status' => $enabled ? 'succeeded' : 'requires_payment_method',
            'description' => "Reserva #{$reservation->id} - tanda de motocross",
            'created' => now()->timestamp,
            'livemode' => false,
            'note' => 'Pago simulado para ejercicio académico. No se ha cobrado dinero real.',
        ];

        return $reservation->payments()->create([
            'provider' => 'mock',
            'payment_type' => $paymentType,
            'amount' => $amount,
            'currency' => $currency,
            'status' => $status,
            'transaction_reference' => $reference,
            'raw_response' => $rawResponse,
        ]);
    }
}
