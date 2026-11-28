<?php

namespace Tests\Feature;

use App\Models\Columnista;
use App\Models\SolicitudColumnista;
use App\Models\User;
use App\Notifications\InvitacionColumnista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitacionColumnistaTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_desde_una_solicitud_crea_columnista_cuenta_y_manda_correo(): void
    {
        Notification::fake();
        $solicitud = SolicitudColumnista::create(['nombre' => 'Ana Pérez', 'correo' => 'Ana@Example.com', 'sobre_mi' => 'Arquitecta']);

        $this->actingAs($this->admin())->postJson("/api/solicitudes-columnista/{$solicitud->id}/invitar")->assertOk();

        $user = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertSame('columnista', $user->rol);
        $this->assertSame('Arquitecta', $user->columnista->bio);
        $this->assertSame('aceptada', $solicitud->fresh()->estado);
        $this->assertSame($user->columnista->id, $solicitud->fresh()->columnista_id);
        Notification::assertSentTo($user, InvitacionColumnista::class);
    }

    public function test_solicitud_sin_correo_no_se_puede_invitar(): void
    {
        $solicitud = SolicitudColumnista::create(['nombre' => 'Ana', 'whatsapp' => '+569']);

        $this->actingAs($this->admin())->postJson("/api/solicitudes-columnista/{$solicitud->id}/invitar")
            ->assertStatus(422)->assertJsonValidationErrors('correo');
    }

    public function test_reenviar_no_duplica_la_cuenta(): void
    {
        Notification::fake();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => 'luis@example.com']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson("/api/columnistas/{$columnista->id}/invitar")->assertOk();
        $this->actingAs($admin)->postJson("/api/columnistas/{$columnista->id}/invitar")->assertOk();

        $this->assertSame(1, User::where('email', 'luis@example.com')->count());
        Notification::assertSentToTimes($columnista->fresh()->user, InvitacionColumnista::class, 2);
    }

    public function test_no_se_puede_invitar_con_el_correo_de_un_admin(): void
    {
        $admin = $this->admin();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => $admin->email]);

        $this->actingAs($admin)->postJson("/api/columnistas/{$columnista->id}/invitar")->assertStatus(422);
        $this->assertSame('admin', $admin->fresh()->rol);
    }

    public function test_el_enlace_define_la_contrasena_y_entra(): void
    {
        Notification::fake();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => 'luis@example.com']);
        $this->actingAs($this->admin())->postJson("/api/columnistas/{$columnista->id}/invitar");
        auth()->logout();

        $user = $columnista->fresh()->user;
        $token = null;
        Notification::assertSentTo($user, InvitacionColumnista::class, function ($n) use (&$token, $user) {
            $token = $n->token;
            $this->get($n->url($user))->assertOk()->assertSee('Define tu contraseña');

            return true;
        });

        $this->post(route('bienvenida.store'), [
            'token' => $token,
            'email' => 'luis@example.com',
            'password' => 'unaClaveLarga2026',
            'password_confirmation' => 'unaClaveLarga2026',
        ])->assertRedirect('/escribir');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);

        // El token ya se usó
        auth()->logout();
        $this->post(route('bienvenida.store'), [
            'token' => $token, 'email' => 'luis@example.com',
            'password' => 'otraClaveLarga2026', 'password_confirmation' => 'otraClaveLarga2026',
        ])->assertSessionHasErrors('email');
    }

    public function test_un_token_vencido_no_sirve(): void
    {
        Notification::fake();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => 'luis@example.com']);
        $this->actingAs($this->admin())->postJson("/api/columnistas/{$columnista->id}/invitar");
        auth()->logout();

        $token = null;
        Notification::assertSentTo($columnista->fresh()->user, InvitacionColumnista::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });

        $this->travel(8)->days();

        $this->post(route('bienvenida.store'), [
            'token' => $token, 'email' => 'luis@example.com',
            'password' => 'unaClaveLarga2026', 'password_confirmation' => 'unaClaveLarga2026',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_correo_sale_en_castellano(): void
    {
        $user = $this->columnistaConCuenta();
        $html = (new InvitacionColumnista('abc'))->toMail($user)->render();

        $this->assertStringContainsString('Definir mi contraseña', $html);
        $this->assertStringContainsString('/bienvenida/abc', $html);
    }
}
