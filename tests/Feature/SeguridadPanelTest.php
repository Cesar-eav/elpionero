<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguridadPanelTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    public function test_la_api_exige_login(): void
    {
        $this->getJson('/api/articulos')->assertUnauthorized();
        $this->deleteJson('/api/articulos/1')->assertUnauthorized();
        $this->postJson('/api/revistas', ['titulo' => 'x'])->assertUnauthorized();
    }

    public function test_un_columnista_no_entra_a_la_api_ni_al_panel(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->getJson('/api/articulos')->assertForbidden();
        $this->actingAs($user)->getJson('/api/solicitudes-columnista')->assertForbidden();
        $this->actingAs($user)->get('/dashboard-vue')->assertForbidden();
        $this->actingAs($user)->get('/suscriptores')->assertForbidden();
    }

    public function test_el_admin_usa_la_api(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/api/articulos')->assertOk();
        $this->actingAs($admin)->getJson('/api/stats')->assertOk()->assertJsonStructure(['por_revisar', 'solicitudes_pendientes']);
    }

    public function test_no_hay_registro_abierto(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.cl', 'password' => 'secreta123', 'password_confirmation' => 'secreta123'])
            ->assertNotFound();
        $this->assertGuest();
    }

    public function test_login_lleva_a_cada_uno_a_su_area(): void
    {
        $columnista = $this->columnistaConCuenta();

        $this->post('/login', ['email' => $columnista->email, 'password' => 'password'])->assertRedirect('/escribir');
    }

    public function test_el_admin_no_usa_el_area_de_columnistas(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/escribir')->assertRedirect('/dashboard-vue');
    }
}
