<?php

namespace Tests\Feature;

use App\Models\Motorbike;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de autorización: propiedad de las reservas y permisos de administrador.
 */
class ReservationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function nextSaturday(): string
    {
        return Carbon::now()->next(Carbon::SATURDAY)->toDateString();
    }

    public function test_usuario_no_puede_modificar_reserva_de_otro(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $motorbike = Motorbike::factory()->create();

        $reservation = Reservation::factory()->for($owner)
            ->onSlot($this->nextSaturday(), '10:00')
            ->create(['motorbike_id' => $motorbike->id]);

        Sanctum::actingAs($other, ['*']);

        $this->putJson("/api/reservations/{$reservation->id}", [
            'reservation_date' => $this->nextSaturday(),
            'reservation_time' => '11:00',
            'motorbike_id' => $motorbike->id,
            'payment_type' => 'full',
        ])->assertForbidden();
    }

    public function test_usuario_no_puede_borrar_reserva_de_otro(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $reservation = Reservation::factory()->for($owner)
            ->onSlot($this->nextSaturday(), '10:00')
            ->create(['motorbike_id' => Motorbike::factory()->create()->id]);

        Sanctum::actingAs($other, ['*']);

        $this->deleteJson("/api/reservations/{$reservation->id}")->assertForbidden();
        $this->assertNotSoftDeleted($reservation);
    }

    public function test_admin_puede_ver_todas_las_reservas(): void
    {
        $admin = User::factory()->admin()->create();
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();

        Reservation::factory()->for($u1)->onSlot($this->nextSaturday(), '10:00')->create(['motorbike_id' => Motorbike::factory()->create()->id]);
        Reservation::factory()->for($u2)->onSlot($this->nextSaturday(), '11:00')->create(['motorbike_id' => Motorbike::factory()->create()->id]);

        Sanctum::actingAs($admin, ['*']);

        $response = $this->getJson('/api/reservations')->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_usuario_normal_no_puede_crear_motos_por_api(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->postJson('/api/admin/motorbikes', [
            'name' => 'Intrusa',
        ])->assertForbidden();
    }

    public function test_admin_puede_crear_motos_por_api(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create(), ['*']);

        $this->postJson('/api/admin/motorbikes', [
            'name' => 'Relámpago',
            'model' => 'Honda CRF250R',
            'is_broken' => false,
        ])->assertCreated()->assertJsonPath('data.name', 'Relámpago');

        $this->assertDatabaseHas('motorbikes', ['name' => 'Relámpago']);
    }
}
