<?php

namespace Tests\Feature\Panel;

use App\Models\Columnista;
use App\Models\SolicitudColumnista;
use App\Models\User;
use App\Notifications\InvitacionColumnista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class SolicitudesTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_solo_entra_el_admin(): void
    {
        $solicitud = $this->solicitud();
        $this->get('/panel/solicitudes')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/solicitudes')->assertForbidden();
        $this->put("/panel/solicitudes/{$solicitud->id}", ['estado' => 'descartada'])->assertForbidden();
        $this->post("/panel/solicitudes/{$solicitud->id}/invitar")->assertForbidden();
        $this->delete("/panel/solicitudes/{$solicitud->id}")->assertForbidden();

        $this->assertSame('pendiente', $solicitud->fresh()->estado);
        Notification::assertNothingSent();
    }

    public function test_lista_y_filtra_por_estado(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/solicitudes')->assertOk()->assertSee('Todavía no hay solicitudes.')
            ->assertDontSee('name="q"', false); // solo se filtra por estado

        $this->solicitud(['nombre' => 'Ana Pendiente', 'whatsapp' => '9 1111 2222']);
        $this->solicitud(['nombre' => 'Luis Descartado', 'estado' => 'descartada']);

        $this->get('/panel/solicitudes')->assertSeeInOrder(['Ana Pendiente', 'Luis Descartado'])->assertSee('https://wa.me/56911112222?text=', false);
        $this->get('/panel/solicitudes?estado=descartada')->assertSee('Luis Descartado')->assertDontSee('Ana Pendiente');
    }

    public function test_cambia_el_estado_y_corrige_el_correo(): void
    {
        $this->entrarComoAdmin();
        $solicitud = $this->solicitud();

        $this->from('/panel/solicitudes')->put("/panel/solicitudes/{$solicitud->id}", ['estado' => 'contactada'])
            ->assertRedirect("/panel/solicitudes#solicitud-{$solicitud->id}");
        $this->put("/panel/solicitudes/{$solicitud->id}", ['correo' => 'nuevo@example.com'])->assertRedirect();

        $this->assertSame(['contactada', 'nuevo@example.com'], [$solicitud->fresh()->estado, $solicitud->fresh()->correo]);
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();
        $solicitud = $this->solicitud();
        $this->solicitud(['nombre' => 'Otra', 'correo' => 'otra@example.com']);

        $this->put("/panel/solicitudes/{$solicitud->id}", ['estado' => 'cualquiera'])->assertSessionHasErrors('estado');

        // Lo mal escrito vuelve solo a su fila
        $html = $this->from('/panel/solicitudes')->followingRedirects()
            ->put("/panel/solicitudes/{$solicitud->id}", ['fila' => $solicitud->id, 'correo' => 'mal-escrito'])
            ->assertSee('El campo correo no es un correo válido.')->assertSee('value="otra@example.com"', false)->getContent();

        $this->assertSame(1, substr_count($html, 'value="mal-escrito"'));
        $this->assertSame('ana@example.com', $solicitud->fresh()->correo);
    }

    public function test_crea_la_cuenta_e_invita(): void
    {
        $this->entrarComoAdmin();
        $solicitud = $this->solicitud(['correo' => 'Ana@Example.com', 'sobre_mi' => 'Arquitecta']);

        $this->post("/panel/solicitudes/{$solicitud->id}/invitar")->assertRedirect()
            ->assertSessionHas('status', 'Invitación enviada a ana@example.com.');

        $user = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertSame('columnista', $user->rol);
        $this->assertSame('Arquitecta', $user->columnista->bio);
        $this->assertSame('aceptada', $solicitud->fresh()->estado);
        Notification::assertSentTo($user, InvitacionColumnista::class);

        $this->get('/panel/solicitudes')->assertSee('Reenviar acceso')->assertDontSee('Crear cuenta e invitar');
    }

    public function test_sin_correo_no_se_puede_invitar(): void
    {
        $this->entrarComoAdmin();
        $solicitud = $this->solicitud(['correo' => null, 'whatsapp' => '+569']);

        $this->post("/panel/solicitudes/{$solicitud->id}/invitar")->assertSessionHasErrors('correo');

        $this->assertSame(0, Columnista::count());
        Notification::assertNothingSent();
    }

    public function test_si_el_correo_falla_se_avisa_y_se_puede_reintentar(): void
    {
        $this->entrarComoAdmin();
        $solicitud = $this->solicitud();
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP caído'));

        $this->from('/panel/solicitudes')->followingRedirects()->post("/panel/solicitudes/{$solicitud->id}/invitar")->assertOk()->assertSee('no salió');

        $this->assertSame('pendiente', $solicitud->fresh()->estado);
    }

    public function test_borra(): void
    {
        $this->entrarComoAdmin();
        $solicitud = $this->solicitud();

        $this->from('/panel/solicitudes')->delete("/panel/solicitudes/{$solicitud->id}")->assertRedirect('/panel/solicitudes');

        $this->assertModelMissing($solicitud);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function solicitud(array $datos = []): SolicitudColumnista
    {
        return SolicitudColumnista::create($datos + ['nombre' => 'Ana Pérez', 'correo' => 'ana@example.com', 'estado' => 'pendiente']);
    }
}
