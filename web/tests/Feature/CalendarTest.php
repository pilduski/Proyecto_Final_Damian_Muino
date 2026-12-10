<?php

namespace Tests\Feature;

use App\Models\Motorbike;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Calendario de ocupación (web y API). */
class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private function nextSaturday(): string
    {
        return Carbon::now()->next(Carbon::SATURDAY)->toDateString();
    }

    public function test_cuenta_las_plazas_ocupadas_de_cada_turno(): void
    {
        $bikes = Motorbike::factory()->count(6)->create(['is_broken' => false]);
        foreach ($bikes->take(5) as $bike) {
            Reservation::factory()->create(['motorbike_id' => $bike->id, 'reservation_date' => $this->nextSaturday(), 'reservation_time' => '10:00']);
        }
        Reservation::factory()->create(['motorbike_id' => $bikes[5]->id, 'reservation_date' => $this->nextSaturday(), 'reservation_time' => '11:00']);

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $days = collect($this->getJson('/api/calendar')->assertOk()->json('data.days'));

        $this->assertTrue($days->every(fn ($d) => in_array($d['day_of_week'], [6, 7])));
        $saturday = collect($days->firstWhere('date', $this->nextSaturday())['slots'])->keyBy('time');
        $this->assertSame(5, $saturday['10:00']['taken']);
        $this->assertTrue($saturday['10:00']['is_full']);
        $this->assertSame(1, $saturday['11:00']['taken']);
        $this->assertSame(4, $saturday['11:00']['free']);
        $this->assertSame(5, $saturday['12:00']['free']);
    }

    public function test_las_plazas_libres_no_pasan_de_las_motos_operativas(): void
    {
        Motorbike::factory()->count(2)->create(['is_broken' => false]);
        Motorbike::factory()->count(3)->create(['is_broken' => true]);

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $days = collect($this->getJson('/api/calendar')->json('data.days'));
        $slot = collect($days->firstWhere('date', $this->nextSaturday())['slots'])->firstWhere('time', '13:00');
        $this->assertSame(2, $slot['free']);
    }

    public function test_la_api_del_calendario_pide_token(): void
    {
        $this->getJson('/api/calendar')->assertUnauthorized();
    }

    public function test_la_pagina_es_publica_y_enlaza_al_formulario_con_dia_y_hora(): void
    {
        Motorbike::factory()->create(['is_broken' => false]);
        $this->get('/calendario')->assertOk()
            ->assertSee('Calendario de ocupación')
            ->assertSee('/reservas/crear?date='.$this->nextSaturday().'&amp;time=12%3A00', false);
    }

    public function test_el_formulario_se_rellena_con_el_dia_y_la_hora_del_enlace(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/reservas/crear?date='.$this->nextSaturday().'&time=12:00')->assertOk()
            ->assertSee('value="'.$this->nextSaturday().'"', false)
            ->assertSee('<option value="12:00" selected', false);
    }
}
