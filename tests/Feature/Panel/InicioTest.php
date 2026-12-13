<?php

namespace Tests\Feature\Panel;

use App\Models\Articulo;
use App\Models\Denuncia;
use App\Models\PdfTracking;
use App\Models\SolicitudColumnista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class InicioTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    public function test_solo_entra_el_admin(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->actingAs($this->columnistaConCuenta())->get('/panel')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/panel')->assertOk();
    }

    public function test_al_entrar_vuelve_al_panel_si_lo_habia_pedido(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get('/panel')->assertRedirect('/login');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/panel');
    }

    public function test_el_login_no_lleva_a_un_columnista_al_panel(): void
    {
        $columnista = $this->columnistaConCuenta();

        $this->get('/panel');
        $this->post('/login', ['email' => $columnista->email, 'password' => 'password'])->assertRedirect('/escribir');
    }

    public function test_no_se_indexa_ni_se_mide(): void
    {
        $this->app['env'] = 'production';

        $this->actingAs(User::factory()->admin()->create())->get('/panel')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('clarity.ms');
    }

    public function test_el_menu_no_ofrece_atractivos_ni_el_panel_antiguo(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/panel')
            ->assertSeeInOrder(['Inicio', 'Columnas', 'Revistas', 'Temas', 'Cable a Tierra', 'Quieren escribir', 'Denuncias', 'Suscriptores', 'Limpiador'])
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Atractivos')
            ->assertDontSee('dashboard-vue');
    }

    public function test_las_direcciones_del_panel_antiguo_redirigen_a_su_seccion(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $destinos = [
            '/dashboard-vue' => '/panel',
            '/dashboard-vue/articulos' => '/panel/columnas',
            '/dashboard-vue/articulos?estado=enviada' => '/panel/columnas?estado=enviada',
            '/dashboard-vue/articulos?edit=7' => '/panel/columnas/7/edit',
            '/dashboard-vue/cable' => '/panel/cable-a-tierra',
            '/dashboard-vue/revistas?edit=3' => '/panel/revistas/3/edit',
            '/dashboard-vue/columnistas/5' => '/panel/columnistas/5',
            '/dashboard-vue/columnistas?edit=5' => '/panel/columnistas/5/edit',
            '/dashboard-vue/solicitudes' => '/panel/solicitudes',
            '/dashboard-vue/temas' => '/panel/temas',
            '/dashboard-vue/denuncias' => '/panel/denuncias',
            '/dashboard-vue/editoriales' => '/panel/editoriales',
            '/dashboard-vue/entrevistas' => '/panel/entrevistas',
            '/dashboard-vue/noticias' => '/panel/noticias',
            '/dashboard-vue/atractivos' => '/panel',
        ];

        foreach ($destinos as $antigua => $nueva) {
            $this->get($antigua)->assertRedirect($nueva);
        }
    }

    public function test_el_enlace_antiguo_de_telegram_se_respeta_al_entrar(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get('/dashboard-vue/solicitudes')->assertRedirect('/login');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/dashboard-vue/solicitudes');
    }

    public function test_muestra_lo_que_espera_respuesta(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/panel')->assertSee('Nada pendiente');

        $columnista = $this->columnistaConCuenta()->columnista;
        $this->columna($columnista, ['estado' => Articulo::ENVIADA]);
        $this->columna($columnista, ['estado' => Articulo::ENVIADA]);
        $this->columna($columnista, ['estado' => Articulo::BORRADOR]);
        SolicitudColumnista::create(['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'estado' => 'pendiente']);
        SolicitudColumnista::create(['nombre' => 'Luis', 'correo' => 'luis@ejemplo.cl', 'estado' => 'descartada']);
        Denuncia::create(['titulo' => 'Poste caído', 'descripcion' => 'En la esquina', 'ubicacion' => 'Cerro Alegre', 'imagen1' => 'denuncias/a.jpg', 'estado' => 'pendiente']);

        $respuesta = $this->actingAs($admin)->get('/panel')->assertDontSee('Nada pendiente')
            ->assertSee('Columnas por revisar')->assertSee('Personas que quieren escribir')->assertSee('Denuncias por aprobar');

        $this->assertSame([2, 1, 1], array_column($respuesta->viewData('pendientes'), 'total'));
        $this->assertStringContainsString('estado=enviada', $respuesta->viewData('pendientes')[0]['enlace']);
        $this->assertSame(2, $respuesta->viewData('totales')[0]['total'], 'Los borradores no se cuentan');
    }

    public function test_cuenta_los_pdf_por_numero_y_por_mes(): void
    {
        $this->travelTo('2026-03-15 12:00:00');
        $this->pdf('uno.pdf', 'download', '2026-03-01 10:00:00');
        $this->pdf('uno.pdf', 'download', '2026-03-14 10:00:00');
        $this->pdf('uno.pdf', 'view', '2026-02-10 10:00:00');
        $this->pdf('dos.pdf', 'view', '2025-04-01 00:00:00');
        $this->pdf('dos.pdf', 'view', '2025-03-31 10:00:00'); // hace más de 12 meses

        $respuesta = $this->actingAs(User::factory()->admin()->create())->get('/panel')
            ->assertSee('Marzo 2026')->assertSee('uno.pdf')->assertSee('14 mar. 2026')
            ->assertDontSee('203.0.113.7'); // la IP es un dato personal
        $pdf = $respuesta->viewData('pdf');

        $this->assertSame([2, 3], [$pdf['descargas'], $pdf['vistas']]);
        $this->assertSame([
            'uno.pdf' => ['descargas' => 2, 'vistas' => 1],
            'dos.pdf' => ['descargas' => 0, 'vistas' => 2],
        ], $pdf['por_pdf']->all());
        $this->assertSame([
            '2026-03' => ['descargas' => 2, 'vistas' => 0],
            '2026-02' => ['descargas' => 0, 'vistas' => 1],
            '2025-04' => ['descargas' => 0, 'vistas' => 1],
        ], $pdf['por_mes']->all());
    }

    public function test_el_pulso_mantiene_la_sesion_y_entrega_el_token(): void
    {
        $this->getJson('/pulso')->assertUnauthorized();

        foreach ([User::factory()->admin()->create(), $this->columnistaConCuenta()] as $user) {
            $this->actingAs($user)->getJson('/pulso')->assertOk()->assertJson(['token' => csrf_token()]);
        }
    }

    private function pdf(string $nombre, string $accion, string $fecha): void
    {
        $registro = new PdfTracking(['pdf_name' => $nombre, 'action' => $accion, 'ip_address' => '203.0.113.7']);
        $registro->created_at = $fecha;
        $registro->save();
    }
}
