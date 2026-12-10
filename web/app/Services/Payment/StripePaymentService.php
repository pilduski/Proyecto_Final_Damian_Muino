<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

/**
 * Pasarela de pago REAL con Stripe Checkout (en modo pruebas).
 *
 * El piloto paga en la página segura de Stripe. Este servicio:
 *  - crea la sesión de Checkout con el importe de la reserva (señal o total),
 *  - registra cada intento en la tabla payments (provider "stripe"),
 *  - caduca sesiones abiertas y hace reembolsos.
 *
 * La reserva solo se da por pagada cuando llega el webhook de Stripe
 * (ver StripeWebhookController + ReservationService::confirmStripePayment).
 */
class StripePaymentService
{
    // Sin parámetro en el constructor a propósito: el contenedor de Laravel
    // inyectaría un StripeClient vacío, sin clave.
    private ?StripeClient $client = null;

    private function stripe(): StripeClient
    {
        return $this->client ??= new StripeClient((string) config('services.stripe.secret'));
    }

    /**
     * Crea una sesión de Checkout para la reserva y devuelve la URL de pago.
     * Antes caduca cualquier sesión anterior todavía abierta, para que no se
     * pueda pagar dos veces la misma reserva.
     *
     * Si el pago se abre desde la app ($fromApp), Stripe vuelve a una página
     * pública que manda al piloto de vuelta a la app: el navegador del móvil
     * no tiene la sesión de la web iniciada.
     */
    public function createCheckout(Reservation $reservation, bool $fromApp = false): string
    {
        $this->expireOpenSessions($reservation);

        $reservation->loadMissing(['motorbike', 'user']);
        $holdMinutes = max(30, (int) config('motocross.payment_hold_minutes', 30));
        // Stripe exige al menos 30 minutos; el minuto extra cubre la latencia de la petición.
        $expiresAt = now()->addMinutes($holdMinutes + 1);

        $payment = $reservation->payments()->create([
            'provider' => 'stripe',
            'payment_type' => $reservation->payment_type,
            'amount' => $reservation->payment_amount,
            'currency' => config('motocross.currency', 'EUR'),
            'status' => 'pending',
        ]);

        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'locale' => 'es',
            'customer_email' => $reservation->user->email,
            'client_reference_id' => (string) $reservation->id,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower(config('motocross.currency', 'EUR')),
                    'unit_amount' => (int) round((float) $reservation->payment_amount * 100),
                    'product_data' => [
                        'name' => 'Tanda de motocross · '.($reservation->payment_type === 'full' ? 'pago total' : 'señal del 20%'),
                        'description' => sprintf('%s a las %s · moto %s',
                            $reservation->reservation_date->format('d/m/Y'),
                            $reservation->reservation_time,
                            $reservation->motorbike?->name ?? '—'),
                    ],
                ],
            ]],
            'metadata' => ['reservation_id' => $reservation->id, 'payment_id' => $payment->id],
            'payment_intent_data' => ['metadata' => ['reservation_id' => $reservation->id, 'payment_id' => $payment->id]],
            'expires_at' => $expiresAt->timestamp,
            'success_url' => $fromApp
                ? route('app.pago', 'completado')
                : route('reservas.pago.completado').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $fromApp
                ? route('app.pago', 'cancelado')
                : route('reservas.pago.cancelado', $reservation),
        ], ['idempotency_key' => 'checkout-payment-'.$payment->id]);

        $payment->update([
            'transaction_reference' => $session->id,
            'raw_response' => $this->summary($session),
        ]);

        // La plaza queda bloqueada mientras dure la sesión (más un margen).
        $reservation->update(['payment_expires_at' => $expiresAt->copy()->addMinutes(5)]);

        return $session->url;
    }

    /** Recupera una sesión de Checkout (para la página de vuelta tras pagar). */
    public function retrieveSession(string $sessionId): Session
    {
        return $this->stripe()->checkout->sessions->retrieve($sessionId);
    }

    /** Busca el Payment local de una sesión de Stripe. */
    public function paymentForSession(Session $session): ?Payment
    {
        return Payment::where('provider', 'stripe')->where('transaction_reference', $session->id)->first()
            ?? Payment::find($session->metadata['payment_id'] ?? null);
    }

    /** Guarda en el Payment local el resultado de la sesión. */
    public function markPayment(Payment $payment, Session $session, string $status): void
    {
        $payment->update([
            'status' => $status,
            'raw_response' => $this->summary($session),
        ]);
    }

    /** Caduca en Stripe las sesiones de la reserva que sigan abiertas. */
    public function expireOpenSessions(Reservation $reservation): void
    {
        $pending = $reservation->payments()
            ->where('provider', 'stripe')
            ->where('status', 'pending')
            ->whereNotNull('transaction_reference')
            ->get();

        foreach ($pending as $payment) {
            try {
                $this->stripe()->checkout->sessions->expire($payment->transaction_reference);
            } catch (\Throwable $e) {
                // Ya caducada o completada: no es un error para nosotros.
                Log::info('[STRIPE] No se pudo caducar la sesión', ['session' => $payment->transaction_reference, 'error' => $e->getMessage()]);
            }
            $payment->update(['status' => 'expired']);
        }
    }

    /**
     * Devuelve por Stripe el último pago cobrado de la reserva.
     * Devuelve false si no había nada que reembolsar.
     */
    public function refund(Reservation $reservation): bool
    {
        $payment = $reservation->payments()
            ->where('provider', 'stripe')
            ->where('status', 'paid')
            ->latest('id')
            ->first();

        $paymentIntent = $payment?->raw_response['payment_intent'] ?? null;
        if (! $paymentIntent) {
            return false;
        }

        $refund = $this->stripe()->refunds->create(
            ['payment_intent' => $paymentIntent, 'metadata' => ['reservation_id' => $reservation->id]],
            ['idempotency_key' => 'refund-payment-'.$payment->id],
        );

        $payment->update([
            'status' => 'refunded',
            'raw_response' => array_merge($payment->raw_response ?? [], [
                'refund_id' => $refund->id,
                'refund_status' => $refund->status,
            ]),
        ]);

        return true;
    }

    /** Lo que guardamos de una sesión (sin datos de tarjeta, que nunca nos llegan). */
    private function summary(Session $session): array
    {
        $data = $session->toArray();
        $intent = $data['payment_intent'] ?? null;

        return [
            'provider' => 'stripe',
            'object' => 'checkout.session',
            'id' => $data['id'] ?? null,
            'status' => $data['status'] ?? null,
            'payment_status' => $data['payment_status'] ?? null,
            'payment_intent' => is_array($intent) ? ($intent['id'] ?? null) : $intent,
            'amount_total' => $data['amount_total'] ?? null,
            'currency' => $data['currency'] ?? null,
            'livemode' => $data['livemode'] ?? null,
        ];
    }
}
