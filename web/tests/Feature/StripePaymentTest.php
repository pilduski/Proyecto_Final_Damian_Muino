<?php

namespace Tests\Feature;

use App\Models\Motorbike;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Payment\StripePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Pago con Stripe Checkout. Las llamadas a Stripe van con dobles y el webhook
 * con eventos firmados como los de Stripe.
 */
class StripePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_test_motos';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'motocross.payment_driver' => 'stripe',
            'services.stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
    }

    private function nextSaturday(): string
    {
        return Carbon::now()->next(Carbon::SATURDAY)->toDateString();
    }

    /** Reserva pendiente de pago con su intento de pago en Stripe. */
    private function pendingReservation(array $attrs = []): Reservation
    {
        $reservation = Reservation::factory()->create(array_merge([
            'reservation_date' => $this->nextSaturday(),
            'reservation_time' => '10:00',
            'payment_type' => 'deposit',
            'payment_amount' => 10,
            'payment_status' => 'pending',
            'payment_expires_at' => now()->addMinutes(30),
            'confirmation_email_sent' => false,
        ], $attrs));

        $reservation->payments()->create([
            'provider' => 'stripe', 'payment_type' => 'deposit', 'amount' => 10,
            'currency' => 'EUR', 'status' => 'pending', 'transaction_reference' => 'cs_test_'.$reservation->id,
        ]);

        return $reservation;
    }

    /** Envía al webhook un evento firmado con el secreto (o con uno falso). */
    private function postWebhook(string $type, array $session, ?string $secret = null)
    {
        $payload = json_encode([
            'id' => 'evt_test_'.uniqid(),
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => array_merge(['object' => 'checkout.session', 'metadata' => []], $session)],
        ]);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret ?? self::WEBHOOK_SECRET);

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    public function test_con_stripe_la_reserva_queda_pendiente_y_devuelve_la_url_de_pago(): void
    {
        $this->partialMock(StripePaymentService::class, fn ($mock) => $mock
            // Desde la API, Stripe vuelve a la página pública de la app.
            ->shouldReceive('createCheckout')->once()->with(\Mockery::type(Reservation::class), true)
            ->andReturn('https://checkout.stripe.com/c/pay/cs_test_x'));

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $motorbike = Motorbike::factory()->create(['is_broken' => false]);

        $this->postJson('/api/reservations', [
            'reservation_date' => $this->nextSaturday(),
            'reservation_time' => '10:00',
            'motorbike_id' => $motorbike->id,
            'payment_type' => 'deposit',
        ])->assertCreated()
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_x');

        // Hasta que Stripe confirma no sale ningún aviso.
        $this->assertSame(0, NotificationLog::count());
    }

    public function test_el_webhook_de_pago_completado_confirma_la_reserva_una_sola_vez(): void
    {
        $reservation = $this->pendingReservation();
        $session = ['id' => 'cs_test_'.$reservation->id, 'payment_status' => 'paid', 'status' => 'complete', 'payment_intent' => 'pi_test_1'];

        $this->postWebhook('checkout.session.completed', $session)->assertOk();
        $this->postWebhook('checkout.session.completed', $session)->assertOk(); // Stripe puede reenviarlo

        $reservation->refresh();
        $this->assertSame('paid', $reservation->payment_status);
        $this->assertNull($reservation->payment_expires_at);
        $this->assertSame('paid', Payment::where('reservation_id', $reservation->id)->value('status'));
        $this->assertSame(1, NotificationLog::where('reservation_id', $reservation->id)->count()); // un email, no dos
    }

    public function test_un_webhook_con_firma_falsa_se_rechaza(): void
    {
        $reservation = $this->pendingReservation();

        $this->postWebhook('checkout.session.completed',
            ['id' => 'cs_test_'.$reservation->id, 'payment_status' => 'paid', 'payment_intent' => 'pi_x'],
            'whsec_de_un_atacante')->assertStatus(400);

        $this->assertSame('pending', $reservation->fresh()->payment_status);
    }

    public function test_si_la_sesion_caduca_sin_pagar_se_libera_la_moto(): void
    {
        $reservation = $this->pendingReservation();

        $this->postWebhook('checkout.session.expired',
            ['id' => 'cs_test_'.$reservation->id, 'payment_status' => 'unpaid', 'status' => 'expired'])->assertOk();

        $this->assertSoftDeleted($reservation);
        $this->assertSame('expired', Payment::where('reservation_id', $reservation->id)->value('status'));
    }

    public function test_una_reserva_pendiente_caducada_no_bloquea_la_moto(): void
    {
        $this->partialMock(StripePaymentService::class, fn ($mock) => $mock
            ->shouldReceive('createCheckout')->andReturn('https://checkout.stripe.com/c/pay/cs_test_y'));

        $old = $this->pendingReservation(['payment_expires_at' => now()->subMinute()]);

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson('/api/reservations', [
            'reservation_date' => $old->reservation_date->toDateString(),
            'reservation_time' => '10:00',
            'motorbike_id' => $old->motorbike_id,
            'payment_type' => 'full',
        ])->assertCreated();

        $this->assertSoftDeleted($old);
    }

    public function test_cancelar_una_reserva_pagada_devuelve_el_dinero(): void
    {
        $this->partialMock(StripePaymentService::class, fn ($mock) => $mock
            ->shouldReceive('refund')->once()->andReturn(true));

        $reservation = $this->pendingReservation(['payment_status' => 'paid', 'payment_expires_at' => null]);
        Sanctum::actingAs($reservation->user, ['*']);

        $this->deleteJson("/api/reservations/{$reservation->id}")
            ->assertOk()
            ->assertJsonPath('data.refunded', true);

        $this->assertSoftDeleted($reservation);
    }

    public function test_la_app_pide_la_url_de_pago_de_una_reserva_pendiente(): void
    {
        $this->partialMock(StripePaymentService::class, fn ($mock) => $mock
            ->shouldReceive('createCheckout')->once()->with(\Mockery::type(Reservation::class), true)
            ->andReturn('https://checkout.stripe.com/c/pay/cs_test_z'));

        $reservation = $this->pendingReservation();
        Sanctum::actingAs($reservation->user, ['*']);

        $this->postJson("/api/reservations/{$reservation->id}/checkout")
            ->assertOk()
            ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_z');

        // Otro piloto no puede pagar la reserva.
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson("/api/reservations/{$reservation->id}/checkout")->assertForbidden();
    }

    public function test_la_pagina_de_vuelta_a_la_app_es_publica(): void
    {
        $this->get('/app/pago/completado')->assertOk()->assertSee('Pago recibido')->assertSee('motosparadisfrutar://reservas');
        $this->get('/app/pago/cancelado')->assertOk()->assertSee('Pago no completado');
        $this->get('/app/pago/otra-cosa')->assertNotFound();
    }

    public function test_la_clave_de_stripe_no_se_repite_entre_entornos(): void
    {
        $payment = $this->pendingReservation()->payments()->first();
        $stripe = app(StripePaymentService::class);

        config(['app.url' => 'https://motos.exileware.com']);
        $production = $stripe->idempotencyKey('checkout', $payment);
        config(['app.url' => 'http://localhost:8000']);
        $local = $stripe->idempotencyKey('checkout', $payment);

        $this->assertSame("checkout-motos.exileware.com-payment-{$payment->id}", $production);
        $this->assertNotSame($production, $local);
    }
}
