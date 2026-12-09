<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Mail\ReservationConfirmed;
use App\Models\Motorbike;
use App\Models\NotificationLog;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Correo real con el buzón de exileware.com (aquí con el mailer de pruebas). */
class EmailTest extends TestCase
{
    use RefreshDatabase;

    private function reserve(User $user)
    {
        Sanctum::actingAs($user, ['*']);

        return $this->postJson('/api/reservations', [
            'reservation_date' => Carbon::now()->next(Carbon::SATURDAY)->toDateString(),
            'reservation_time' => '10:00',
            'motorbike_id' => Motorbike::factory()->create(['is_broken' => false, 'name' => 'Rayo'])->id,
            'payment_type' => 'deposit',
        ]);
    }

    public function test_al_reservar_se_envia_la_confirmacion_al_piloto(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'piloto@example.com']);

        $this->reserve($user)->assertCreated();

        Mail::assertSent(ReservationConfirmed::class, fn ($mail) => $mail->hasTo('piloto@example.com')
            && $mail->hasReplyTo('reservas@exileware.com'));
        $this->assertSame('sent', NotificationLog::value('status'));
        $this->assertTrue((bool) Reservation::value('confirmation_email_sent'));
    }

    public function test_si_falla_el_correo_la_reserva_no_se_pierde(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP caído'));

        $this->reserve(User::factory()->create())->assertCreated();

        $this->assertSame(1, Reservation::count());
        $this->assertSame('failed', NotificationLog::value('status'));
        $this->assertFalse((bool) Reservation::value('confirmation_email_sent'));
    }

    public function test_el_correo_de_confirmacion_lleva_los_datos_de_la_reserva(): void
    {
        $reservation = Reservation::factory()->create([
            'reservation_time' => '12:00', 'payment_type' => 'deposit', 'payment_amount' => 10, 'total_price' => 50,
        ]);

        $html = (new ReservationConfirmed($reservation->load('motorbike', 'user')))->render();

        $this->assertStringContainsString('12:00', $html);
        $this->assertStringContainsString($reservation->motorbike->name, $html);
        $this->assertStringContainsString('40,00 €', $html); // pendiente en la pista
        $this->assertStringNotContainsStringIgnoringCase('whatsapp', $html);
    }

    public function test_el_formulario_de_contacto_llega_al_buzon_del_negocio(): void
    {
        Mail::fake();

        $this->post('/contacto', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Quiero reservar para un grupo de cuatro.', 'privacy' => '1',
        ])->assertRedirect('/contacto')->assertSessionHas('status');

        Mail::assertSent(ContactMessage::class, fn ($mail) => $mail->hasTo('reservas@exileware.com')
            && $mail->hasReplyTo('ana@example.com')
            && str_contains($mail->body, 'grupo de cuatro'));
    }

    public function test_los_bots_que_rellenan_la_trampa_no_envian_nada(): void
    {
        Mail::fake();

        $this->post('/contacto', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Compra barato ahora mismo', 'web' => 'http://spam.example', 'privacy' => '1',
        ])->assertSessionHasErrors('web');

        Mail::assertNothingSent();
    }

    public function test_el_formulario_valida_los_datos(): void
    {
        Mail::fake();

        $this->post('/contacto', ['name' => '', 'email' => 'no-es-un-email', 'message' => 'corto'])
            ->assertSessionHasErrors(['name', 'email', 'message', 'privacy']);

        Mail::assertNothingSent();
    }

    public function test_el_formulario_no_se_puede_usar_para_enviar_en_masa(): void
    {
        Mail::fake();
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Mensaje de prueba suficientemente largo', 'privacy' => '1'];

        foreach (range(1, 3) as $i) {
            $this->post('/contacto', $data)->assertRedirect('/contacto');
        }
        $this->post('/contacto', $data)->assertStatus(429);

        Mail::assertSentCount(3);
    }
}
