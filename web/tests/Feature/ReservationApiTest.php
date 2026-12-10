<?php

namespace Tests\Feature;

use App\Models\Motorbike;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Reglas de la pista probadas por la API.
 */
class ReservationApiTest extends TestCase
{
    use RefreshDatabase;

    /** Próximo sábado. */
    private function nextSaturday(): string
    {
        return Carbon::now()->next(Carbon::SATURDAY)->toDateString();
    }

    private function actingAsUser(array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    public function test_usuario_puede_crear_reserva_valida(): void
    {
        $this->actingAsUser();
        $motorbike = Motorbike::factory()->create(['is_broken' => false]);

        $response = $this->postJson('/api/reservations', [
            'reservation_date' => $this->nextSaturday(),
            'reservation_time' => '10:00',
            'motorbike_id' => $motorbike->id,
            'payment_type' => 'deposit',
            'comments' => 'Primera tanda',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment.status', 'mock_paid')
            ->assertJsonPath('data.payment.amount', '10.00');

        $reservation = Reservation::first();
        $this->assertSame('mock_paid', $reservation->payment_status);
        $this->assertTrue((bool) $reservation->confirmation_email_sent);

        // Pago y aviso guardados en la BD.
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(1, Payment::where('status', 'mock_paid')->count());
        $this->assertSame(1, NotificationLog::where('channel', 'email')->count());
    }

    public function test_no_se_puede_reservar_moto_averiada(): void
    {
        $this->actingAsUser();
        $broken = Motorbike::factory()->broken()->create();

        $this->postJson('/api/reservations', [
            'reservation_date' => $this->nextSaturday(),
            'reservation_time' => '10:00',
            'motorbike_id' => $broken->id,
            'payment_type' => 'full',
        ])->assertStatus(422)->assertJsonValidationErrors('motorbike_id');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_no_se_puede_duplicar_moto_en_el_mismo_turno(): void
    {
        $motorbike = Motorbike::factory()->create();
        $date = $this->nextSaturday();

        // El piloto A coge la moto en el turno.
        Reservation::factory()->for(User::factory())->onSlot($date, '11:00')->create([
            'motorbike_id' => $motorbike->id,
        ]);

        // El piloto B intenta la misma moto.
        $this->actingAsUser();
        $this->postJson('/api/reservations', [
            'reservation_date' => $date,
            'reservation_time' => '11:00',
            'motorbike_id' => $motorbike->id,
            'payment_type' => 'deposit',
        ])->assertStatus(422)->assertJsonValidationErrors('motorbike_id');
    }

    public function test_no_se_pueden_superar_5_pilotos_por_turno(): void
    {
        $date = $this->nextSaturday();
        $motorbikes = Motorbike::factory()->count(6)->create();

        // Turno lleno con 5 reservas.
        foreach (range(0, 4) as $i) {
            Reservation::factory()->for(User::factory())->onSlot($date, '12:00')->create([
                'motorbike_id' => $motorbikes[$i]->id,
            ]);
        }

        // El sexto piloto no entra aunque haya moto libre.
        $this->actingAsUser();
        $this->postJson('/api/reservations', [
            'reservation_date' => $date,
            'reservation_time' => '12:00',
            'motorbike_id' => $motorbikes[5]->id,
            'payment_type' => 'full',
        ])->assertStatus(422)->assertJsonValidationErrors('reservation_time');
    }

    public function test_no_se_puede_reservar_entre_semana(): void
    {
        $this->actingAsUser();
        $motorbike = Motorbike::factory()->create();
        $monday = Carbon::now()->next(Carbon::MONDAY)->toDateString();

        $this->postJson('/api/reservations', [
            'reservation_date' => $monday,
            'reservation_time' => '10:00',
            'motorbike_id' => $motorbike->id,
            'payment_type' => 'deposit',
        ])->assertStatus(422)->assertJsonValidationErrors('reservation_date');
    }

    public function test_no_se_puede_reservar_con_mas_de_30_dias(): void
    {
        $this->actingAsUser();
        $motorbike = Motorbike::factory()->create();

        // Sábado a más de 30 días.
        $farDate = Carbon::today()->addDays(31)->next(Carbon::SATURDAY)->toDateString();

        $this->postJson('/api/reservations', [
            'reservation_date' => $farDate,
            'reservation_time' => '10:00',
            'motorbike_id' => $motorbike->id,
            'payment_type' => 'deposit',
        ])->assertStatus(422)->assertJsonValidationErrors('reservation_date');
    }

    public function test_solo_se_muestran_reservas_futuras(): void
    {
        $user = $this->actingAsUser();
        $motorbike = Motorbike::factory()->create();

        // Una futura y una pasada.
        Reservation::factory()->for($user)->onSlot($this->nextSaturday(), '10:00')->create(['motorbike_id' => $motorbike->id]);
        Reservation::factory()->for($user)->past()->create(['motorbike_id' => Motorbike::factory()->create()->id]);

        $response = $this->getJson('/api/reservations')->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
