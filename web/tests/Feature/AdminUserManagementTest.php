<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_un_usuario_normal_no_puede_acceder_al_listado_de_usuarios(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.usuarios.index'))
            ->assertForbidden();
    }

    public function test_admin_ve_el_listado_paginado(): void
    {
        User::factory()->count(3)->create();

        $this->actingAs($this->admin)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee('Usuarios');
    }

    public function test_admin_puede_bloquear_a_un_usuario(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.usuarios.block', $user))
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->isBlocked());
        $this->assertNotNull($user->blocked_at);
    }

    public function test_usuario_bloqueado_no_puede_iniciar_sesion(): void
    {
        $user = User::factory()->create([
            'email' => 'bloqueado@motos.test',
            'password' => Hash::make('password'),
            'is_blocked' => true,
            'blocked_at' => now(),
        ]);

        $this->post(route('login'), [
            'email' => 'bloqueado@motos.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_usuario_bloqueado_pierde_la_sesion_en_la_siguiente_peticion(): void
    {
        $user = User::factory()->create();

        // Inicia sesión normalmente.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        // Lo bloqueamos en BD directamente (simula que el admin lo bloquea en otra pestaña).
        $user->update(['is_blocked' => true, 'blocked_at' => now()]);

        // En su siguiente petición autenticada, el middleware lo expulsa al login.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_no_puede_bloquearse_a_si_mismo(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.usuarios.block', $this->admin))
            ->assertSessionHasErrors('block');

        $this->admin->refresh();
        $this->assertFalse($this->admin->isBlocked());
    }

    public function test_bloquear_borra_las_sesiones_activas_del_usuario(): void
    {
        $user = User::factory()->create();

        // Simulamos una sesión activa de ese usuario en la tabla sessions.
        DB::table('sessions')->insert([
            'id' => 'fake-session-id-1',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode('x'),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.usuarios.block', $user))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_admin_puede_desbloquear(): void
    {
        $user = User::factory()->create([
            'is_blocked' => true,
            'blocked_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.usuarios.unblock', $user))
            ->assertRedirect();

        $user->refresh();
        $this->assertFalse($user->isBlocked());
        $this->assertNull($user->blocked_at);
    }

    public function test_admin_puede_cambiar_la_contrasena_de_otro_usuario(): void
    {
        $user = User::factory()->create([
            'email' => 'pepe@motos.test',
            'password' => Hash::make('viejaPw'),
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.usuarios.password', $user), [
                'password' => 'nuevaPw2026',
                'password_confirmation' => 'nuevaPw2026',
            ])
            ->assertRedirect(route('admin.usuarios.edit', $user));

        // Logout admin, intento login con la nueva pw.
        auth()->logout();
        $this->post(route('login'), [
            'email' => 'pepe@motos.test',
            'password' => 'nuevaPw2026',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_password_corta_es_rechazada(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.usuarios.password', $user), [
                'password' => 'corta',
                'password_confirmation' => 'corta',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_admin_puede_cambiar_el_rol(): void
    {
        $user = User::factory()->create(['role' => 'user', 'name' => 'Pepe', 'phone' => '600111222']);

        $this->actingAs($this->admin)
            ->put(route('admin.usuarios.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => 'admin',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->isAdmin());
    }

    public function test_no_se_puede_degradar_al_ultimo_admin(): void
    {
        // Solo queda $this->admin como admin. Lo intentamos degradar.
        $this->actingAs($this->admin)
            ->put(route('admin.usuarios.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'phone' => $this->admin->phone,
                'role' => 'user',
            ])
            ->assertSessionHasErrors('role');

        $this->admin->refresh();
        $this->assertTrue($this->admin->isAdmin());
    }

    public function test_admin_puede_eliminar_otro_usuario(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.usuarios.destroy', $user))
            ->assertRedirect(route('admin.usuarios.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_no_puede_eliminarse_a_si_mismo(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.usuarios.destroy', $this->admin))
            ->assertSessionHasErrors('destroy');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_puede_filtrar_por_rol_y_estado(): void
    {
        User::factory()->create(['name' => 'PepeActivo', 'is_blocked' => false]);
        User::factory()->create(['name' => 'PacoBloqueado', 'is_blocked' => true, 'blocked_at' => now()]);
        User::factory()->admin()->create(['name' => 'OtroAdmin']);

        $this->actingAs($this->admin)
            ->get(route('admin.usuarios.index', ['status' => 'blocked']))
            ->assertOk()
            ->assertSee('PacoBloqueado')
            ->assertDontSee('PepeActivo');

        $this->actingAs($this->admin)
            ->get(route('admin.usuarios.index', ['role' => 'admin']))
            ->assertOk()
            ->assertSee('OtroAdmin')
            ->assertDontSee('PepeActivo');
    }
}
