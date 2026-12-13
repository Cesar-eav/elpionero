<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguridadPanelTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    public function test_el_panel_exige_login(): void
    {
        $this->get('/panel/columnas')->assertRedirect('/login');
        $this->delete('/panel/columnas/1')->assertRedirect('/login');
        $this->post('/panel/revistas', ['titulo' => 'x'])->assertRedirect('/login');
        $this->get('/dashboard-vue')->assertRedirect('/login');
    }

    public function test_un_columnista_no_entra_al_panel(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->get('/panel/columnas')->assertForbidden();
        $this->actingAs($user)->get('/panel/solicitudes')->assertForbidden();
        $this->actingAs($user)->post('/panel/revistas', ['titulo' => 'x'])->assertForbidden();
        $this->actingAs($user)->get('/dashboard-vue')->assertForbidden();
        $this->actingAs($user)->get('/panel/suscriptores')->assertForbidden();
    }

    public function test_el_admin_usa_el_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/panel/columnas')->assertOk();
        $this->actingAs($admin)->get('/panel')->assertOk();
    }

    /** La API y las rutas antiguas del panel se retiraron */
    public function test_no_quedan_la_api_ni_las_rutas_antiguas(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['/api/articulos', '/api/stats', '/api/revistas-list', '/api/columnistas-list', '/api/categorias', '/api/pdf-stats', '/articulos', '/revistas', '/columnistas', '/admin/noticias', '/gps-buscar', '/suscriptores', '/admin/suscriptores', '/limpiador-correos'] as $direccion) {
            $this->get($direccion)->assertNotFound();
        }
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
        $this->actingAs(User::factory()->admin()->create())->get('/escribir')->assertRedirect('/panel');
    }
}
