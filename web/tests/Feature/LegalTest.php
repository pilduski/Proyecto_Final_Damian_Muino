<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Páginas legales y consentimiento (RGPD, LOPDGDD y LSSI). */
class LegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_paginas_legales_existen_y_estan_enlazadas_en_toda_la_web(): void
    {
        $this->get('/aviso-legal')->assertOk()->assertSee('Titular')->assertSee('reservas@exileware.com');
        $this->get('/privacidad')->assertOk()->assertSee('Tus derechos')->assertSee('Agencia Española de Protección de Datos');
        $this->get('/cookies')->assertOk()->assertSee('XSRF-TOKEN')->assertSee(config('session.cookie'));

        $this->get('/')->assertSee(route('privacidad'))->assertSee(route('aviso-legal'))->assertSee(route('cookies'));
    }

    public function test_la_privacidad_describe_la_configuracion_real(): void
    {
        config(['motocross.payment_driver' => 'mock', 'chatbot.driver' => 'ollama']);
        $this->get('/privacidad')->assertSee('pagos de esta web son')->assertSee('no se envían a ninguna empresa de IA', false);

        config(['motocross.payment_driver' => 'stripe', 'chatbot.driver' => 'anthropic']);
        $this->get('/privacidad')->assertSee('Stripe')->assertSee('Anthropic');
    }

    public function test_sin_aceptar_la_privacidad_no_se_crea_la_cuenta(): void
    {
        $this->post('/registro', [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'secreto123', 'password_confirmation' => 'secreto123',
        ])->assertSessionHasErrors('privacy');

        $this->assertSame(0, User::count());
    }

    public function test_al_registrarse_se_guarda_cuando_acepto_la_privacidad(): void
    {
        $this->post('/registro', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'privacy' => '1',
            'password' => 'secreto123', 'password_confirmation' => 'secreto123',
        ])->assertRedirect();

        $this->assertNotNull(User::where('email', 'ana@example.com')->value('privacy_accepted_at'));
    }

    public function test_la_api_tambien_exige_el_consentimiento(): void
    {
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secreto123', 'password_confirmation' => 'secreto123'];

        $this->postJson('/api/register', $data)->assertStatus(422)->assertJsonValidationErrors('privacy');
        $this->postJson('/api/register', $data + ['privacy' => true])->assertSuccessful();
    }

    public function test_el_formulario_de_contacto_exige_el_consentimiento(): void
    {
        Mail::fake();

        $this->post('/contacto', ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Hola, tengo una duda.'])
            ->assertSessionHasErrors('privacy');

        Mail::assertNothingSent();
    }

    public function test_la_portada_no_anuncia_una_app_que_no_esta_publicada(): void
    {
        $this->get('/')->assertDontSee('play.google.com')->assertSee('próximamente');
    }

    public function test_el_video_de_youtube_solo_se_carga_con_consentimiento(): void
    {
        // Sin consentimiento no hay iframe: la dirección va en un data-atributo y la carga el JS al aceptar.
        $this->get('/')->assertOk()
            ->assertSee('data-video-src="https://www.youtube-nocookie.com/embed/azqPQzTWq_s', false)
            ->assertDontSee('<iframe', false)
            ->assertSee('Rechazar')->assertSee('Aceptar vídeo')
            ->assertSee('Wolfgang Schmerer');
        $this->get('/cookies')->assertSee('youtube-nocookie.com')->assertSee('Solo se carga si lo aceptas', false)
            ->assertSee('Rechazar o retirar el consentimiento');

        // Sin id no se muestra.
        config(['motocross.home_video.youtube_id' => '']);
        $this->get('/')->assertDontSee('youtube-nocookie.com', false);
    }

    public function test_atencion_al_piloto_y_texto_de_los_pagos(): void
    {
        $this->get('/ubicacion')->assertOk()
            ->assertSee('Atención al piloto')
            ->assertSee('mailto:pilotos@exileware.com', false)
            ->assertSee('tel:951000000', false);

        config(['motocross.payment_driver' => 'stripe']);
        $this->get('/')->assertSee('Stripe en modo pruebas')->assertDontSee('Los pagos son simulados');
        config(['motocross.payment_driver' => 'mock']);
        $this->get('/')->assertSee('Los pagos son simulados');
    }
}
