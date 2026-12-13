<?php

namespace Tests\Feature\Panel;

use App\Models\Suscriptor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

/** Suscriptores y Limpiador de correos */
class SuscriptoresTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_solo_entra_el_admin(): void
    {
        $columnista = $this->columnistaConCuenta();

        foreach (['/panel/suscriptores', '/panel/limpiador'] as $direccion) {
            $this->get($direccion)->assertRedirect('/login');
        }
        foreach (['/panel/suscriptores', '/panel/limpiador', '/suscriptores', '/limpiador-correos'] as $direccion) {
            $this->actingAs($columnista)->get($direccion)->assertForbidden();
        }
    }

    public function test_lista_los_correos_paginados_los_mas_nuevos_primero(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/panel/suscriptores')->assertOk()->assertSee('Todavía no hay suscriptores');

        foreach (range(1, 51) as $n) {
            Suscriptor::create(['email' => sprintf('persona%02d@ejemplo.cl', $n)]);
        }

        $this->actingAs($admin)->get('/panel/suscriptores')->assertOk()
            ->assertSee('51 correos anotados')
            ->assertSeeInOrder(['persona51@ejemplo.cl', 'persona50@ejemplo.cl'])
            ->assertDontSee('persona01@ejemplo.cl');
        $this->actingAs($admin)->get('/panel/suscriptores?page=2')->assertSee('persona01@ejemplo.cl');
    }

    public function test_el_limpiador_conserva_su_funcionamiento(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/panel/limpiador')->assertOk()
            ->assertSee('Limpiador de correos')
            ->assertSee('id="input-emails"', false)
            ->assertSee('function limpiarCorreos()', false)
            ->assertSee('placeholder="ejemplo@mail.com', false);
    }

    public function test_las_direcciones_antiguas_redirigen_y_el_menu_apunta_a_las_nuevas(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/suscriptores')->assertRedirect('/panel/suscriptores');
        $this->actingAs($admin)->get('/admin/suscriptores')->assertRedirect('/panel/suscriptores');
        $this->actingAs($admin)->get('/limpiador-correos')->assertRedirect('/panel/limpiador');

        $this->actingAs($admin)->get('/panel')
            ->assertSee('href="' . route('panel.suscriptores.index') . '"', false)
            ->assertSee('href="' . route('panel.limpiador.index') . '"', false);
    }
}
