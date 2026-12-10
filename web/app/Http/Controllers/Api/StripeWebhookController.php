<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\StripePaymentService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

/**
 * POST /api/stripe/webhook
 *
 * Avisos de Stripe sobre los pagos. Solo se aceptan si la cabecera Stripe-Signature
 * cuadra con el secreto del webhook.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripePaymentService $stripe, ReservationService $reservations): Response
    {
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) config('services.stripe.webhook_secret'),
            );
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            Log::warning('[STRIPE] Webhook rechazado', ['error' => $e->getMessage()]);

            return response('Firma no válida', 400);
        }

        $object = $event->data->object;
        if (! $object instanceof Session) {
            return response('Ignorado', 200);
        }

        $payment = $stripe->paymentForSession($object);
        if (! $payment) {
            Log::warning('[STRIPE] Sesión sin pago local', ['session' => $object->id, 'event' => $event->type]);

            return response('Sin pago asociado', 200);
        }

        match ($event->type) {
            // Con tarjeta llega ya pagado; los pagos diferidos llegan con async_payment_succeeded.
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $reservations->confirmStripePayment($payment, $object),
            'checkout.session.expired', 'checkout.session.async_payment_failed' => $reservations->expireStripePayment($payment, $object),
            default => null,
        };

        return response('OK', 200);
    }
}
