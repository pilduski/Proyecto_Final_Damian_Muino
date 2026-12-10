<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Str;

/**
 * Pago simulado: no cobra nada. Genera una referencia MOCK-XXXXXXXX y guarda
 * el Payment con una respuesta JSON parecida a la de una pasarela real.
 */
class MockPaymentService
{
    /**
     * Simula el cobro y devuelve el Payment.
     *
     * @param  'deposit'|'full'  $paymentType
     */
    public function charge(Reservation $reservation, float $amount, string $paymentType): Payment
    {
        $enabled = (bool) config('motocross.mock.payment', true);
        $currency = config('motocross.currency', 'EUR');
        $reference = 'MOCK-'.strtoupper(Str::random(8));

        // Estado del pago simulado.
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
