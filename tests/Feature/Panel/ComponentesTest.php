<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use App\Support\ContenidoSeguro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

/** <x-panel> y las piezas de formulario que usan todas las secciones */
class ComponentesTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private const FORMULARIO = <<<'BLADE'
        <x-panel titulo="Prueba">
            <form method="POST">
                <x-panel.area nombre="resumen" etiqueta="Resumen" valor="Guardado" />
                <x-panel.selector nombre="tema" etiqueta="Tema" :opciones="[1 => 'Ascensores', 2 => 'Patrimonio']" valor="1" vacio="Sin tema" />
                <x-panel.archivo nombre="imagen" etiqueta="Imagen" actual="noticias/a b.jpg" :maximo="5" />
                <x-panel.editor nombre="cuerpo" etiqueta="Texto" :valor="$cuerpo" />
            </form>
        </x-panel>
        BLADE;

    private string $cuerpo = '<p style="color:red">Uno' . "\n\n" . 'Dos</p><table><tr><td>"Celda"</td></tr></table>';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->group(function () {
            Route::get('/prueba', fn () => \Blade::render(self::FORMULARIO, ['cuerpo' => $this->cuerpo]));
            Route::post('/prueba', fn () => request()->validate(['titulo' => 'required', 'resumen' => 'max:3'], ['titulo.required' => 'Falta el título.', 'resumen.max' => 'Muy largo.']));
            Route::get('/prueba-aviso', fn () => redirect('/prueba')->with('status', 'Guardado bien.'));
        });
    }

    public function test_el_formulario_muestra_lo_guardado(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/prueba')->assertOk()
            ->assertSee('>Guardado</textarea>', false)
            ->assertSee('<option value="1" selected>Ascensores</option>', false)
            ->assertSee('data-maximo="5"', false)
            ->assertSee('Imagen actual')
            // El campo lleva el HTML intacto; el editor recibe los párrafos ya separados
            ->assertSee('name="cuerpo" value="' . e($this->cuerpo) . '"', false)
            ->assertSee(e('>Uno</p><p'), false)
            ->assertDontSee('No se guardó')
            ->assertDontSee('elígelo otra vez');
    }

    public function test_despues_de_un_error_conserva_lo_escrito_y_lo_explica(): void
    {
        $this->actingAs(User::factory()->admin()->create())->from('/prueba')->followingRedirects()
            ->post('/prueba', ['resumen' => 'Lo que escribí', 'tema' => '2', 'cuerpo' => '<p>Nuevo</p>'])
            ->assertSee('No se guardó')->assertSee('Falta el título.')->assertSee('Muy largo.')
            ->assertSee('id="resumen-error"', false)
            ->assertSee('>Lo que escribí</textarea>', false)
            ->assertSee('<option value="2" selected>Patrimonio</option>', false)
            ->assertSee('value="&lt;p&gt;Nuevo&lt;/p&gt;"', false)
            ->assertSee('elígelo otra vez');
    }

    public function test_muestra_el_aviso_de_lo_que_se_hizo(): void
    {
        $this->actingAs(User::factory()->admin()->create())->followingRedirects()->get('/prueba-aviso')->assertSee('Guardado bien.');
    }

    public function test_el_columnista_solo_ve_su_menu(): void
    {
        $this->actingAs($this->columnistaConCuenta())->get('/prueba')->assertOk()
            ->assertSee('Mis columnas')->assertSee('Mi perfil')->assertSee('Escritorio de columnistas')
            ->assertDontSee('dashboard-vue')->assertDontSee('Suscriptores');
    }

    public function test_borrar_pide_confirmacion_y_el_estado_se_entiende(): void
    {
        $this->blade('<x-panel.borrar accion="/x" :pregunta="$p" />', ['p' => '¿Borrar «Uno»?'])
            ->assertSee('data-confirmar="¿Borrar «Uno»?"', false)->assertSee('value="DELETE"', false)->assertSee('Borrar');
        $this->blade('<x-panel.estado valor="enviada" />')->assertSee('En revisión');
        $this->blade('<x-panel.estado valor="aprobada">Sale con el número</x-panel.estado>')->assertSee('Sale con el número')->assertDontSee('Aprobada');
        $this->blade('<x-panel.estado valor="otro_estado" />')->assertSee('Otro estado');
    }

    public function test_los_filtros_conservan_la_busqueda_y_se_pueden_quitar(): void
    {
        Route::middleware('web')->get('/lista', fn () => \Blade::render('<x-panel.filtros buscar="Buscar por título" />'));

        $this->get('/lista?page=2')->assertSee('Buscar por título')->assertDontSee('Quitar filtros');
        $this->get('/lista?q=puerto')->assertSee('value="puerto"', false)->assertSee('Quitar filtros');
    }

    public function test_limpiar_no_borra_el_texto_que_el_editor_deja_pegar(): void
    {
        $this->assertSame('<h2>Uno</h2><h4>Dos</h4><h4 class="ql-align-center">Tres</h4>', ContenidoSeguro::limpiar('<h1>Uno</h1><h5>Dos</h5><H6 class="ql-align-center">Tres</H6>'));
        $this->assertSame('<p>Nota<sup>1</sup>, CO<sub>2</sub> y <code>código</code></p>', ContenidoSeguro::limpiar('<p>Nota<sup>1</sup>, CO<sub>2</sub> y <code>código</code></p>'));
        $this->assertSame('<div><div>Línea</div></div>', ContenidoSeguro::limpiar('<div class="ql-code-block-container" onclick="x()"><div class="ql-code-block">Línea</div></div>'));
        $this->assertSame('', ContenidoSeguro::limpiar('<script>alert(1)</script><style>p{}</style>'));
    }

    public function test_reconoce_un_texto_sin_cambios(): void
    {
        $this->assertTrue(ContenidoSeguro::esIgual(str_replace("\n", "\r\n", $this->cuerpo), $this->cuerpo . "\n"));
        $this->assertTrue(ContenidoSeguro::esIgual(null, ''));
        $this->assertFalse(ContenidoSeguro::esIgual('<p>Uno</p>', $this->cuerpo));
    }
}
