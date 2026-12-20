<?php

namespace Tests\Feature;

use App\Jobs\ProcesarDenuncia;
use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Models\Denuncia;
use App\Models\Editorial;
use App\Models\Entrevista;
use App\Models\Noticia;
use App\Models\Revista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Páginas públicas: abren, no filtran lo que no está publicado y no llevan publicidad */
class SitioPublicoTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private Columnista $columnista;
    private Revista $publicada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::fake();
        Storage::fake('public');

        $this->columnista = Columnista::create(['nombre' => 'Juana Pérez', 'email' => 'juana@ejemplo.cl']);
        $this->publicada = $this->revista(['titulo' => 'Numero publicado', 'numero' => 3, 'pdf' => 'EPDV.pdf', 'fecha_publicacion' => '2026-04-29']);
        $enPreparacion = $this->revista(['titulo' => 'Numero secreto', 'publicada' => false]);

        $this->columna($this->columnista, ['titulo' => 'Escaleras del cerro', 'estado' => Articulo::APROBADA, 'revista_id' => $this->publicada->id]);
        $this->cable('Cable visible', ['autores' => [['nombre' => 'Juana Perez']]]);
        $this->cable('Borrador sobre escaleras', ['publicado' => false]);
        Editorial::create(['titulo' => 'Editorial visible', 'slug' => 'editorial-visible', 'contenido' => '<p>Texto</p>', 'revista_id' => $this->publicada->id]);
        Editorial::create(['titulo' => 'Editorial secreta sobre escaleras', 'slug' => 'editorial-secreta', 'contenido' => '<p>Texto</p>', 'revista_id' => $enPreparacion->id]);
        Entrevista::create(['titulo' => 'Entrevista visible', 'slug' => 'entrevista-visible', 'entrevistado' => 'Ana Soto', 'cargo' => 'Ingeniera', 'contenido' => '<p>Hola</p>', 'fecha_publicacion' => '2026-02-01']);
        Noticia::create(['titulo' => 'Nota visible', 'slug' => 'nota-visible', 'cuerpo' => '<p>Hola</p>', 'fecha_publicacion' => '2026-01-01']);
        Denuncia::create(['titulo' => 'Hoyo visible', 'descripcion' => 'Un hoyo', 'ubicacion' => 'Calle Uno', 'estado' => 'aprobada', 'imagen1' => 'denuncias/x.jpg']);
        Denuncia::create(['titulo' => 'Hoyo pendiente', 'descripcion' => 'Otro', 'ubicacion' => 'Calle Dos', 'estado' => 'pendiente', 'imagen1' => 'denuncias/y.jpg']);
    }

    private function cable(string $titulo, array $datos = []): CableATierra
    {
        return CableATierra::create($datos + ['titulo' => $titulo, 'slug' => \Illuminate\Support\Str::slug($titulo), 'resumen' => 'Resumen',
            'contenido' => '<p>Texto</p>', 'fecha_publicacion' => '2026-10-01', 'publicado' => true]);
    }

    public function test_la_entrevista_muestra_sus_ideas_clave_antes_del_texto(): void
    {
        $this->get('/entrevista/entrevista-visible')->assertOk()->assertDontSee('Ideas clave');

        Entrevista::where('slug', 'entrevista-visible')->first()->update(['ideas_clave' => ['El puerto necesita la ciudad', 'Los cerros piden escaleras']]);

        $this->get('/entrevista/entrevista-visible')
            ->assertSeeInOrder(['Ideas clave', 'El puerto necesita la ciudad', 'Los cerros piden escaleras', 'Hola'])
            ->assertSee('<meta name="description" content="El puerto necesita la ciudad', false);
    }

    public function test_nosotros_no_nombra_personas_pero_guarda_las_fichas(): void
    {
        $this->get('/nosotros')->assertSee('Quiénes somos')->assertDontSee('Macarena')->assertDontSee('César Andrade')->assertDontSee('linkedin');

        config(['equipo.mostrar' => true]);

        $this->get('/nosotros')->assertSee('Macarena Gómez Acevedo')->assertSee('César Andrade Valdebenito')->assertDontSee('Quiénes somos');
    }

    public static function paginas(): array
    {
        return collect([
            '/', '/columnas', '/temas', '/firmas', '/revistas-lista', '/revista/numero-publicado', '/editoriales', '/editorial/editorial-visible',
            '/entrevistas', '/entrevista/entrevista-visible', '/cable-a-tierra', '/cable-a-tierra/cable-visible', '/articulo/escaleras-del-cerro',
            '/noticias', '/noticia/nota-visible', '/denuncias', '/denuncias/hoyo-visible', '/denuncia', '/denuncia/gracias', '/nosotros', '/apoyanos',
            '/gracias-aporte', '/data-valparaiso', '/data-valparaiso/poblacion-historica', '/buscar', '/buscar?q=escaleras', '/login', '/forgot-password', '/reset-password/abc?email=luis@ejemplo.cl', '/bienvenida/abc?email=luis@ejemplo.cl',
        ])->mapWithKeys(fn ($p) => [$p => [$p]])->all();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('paginas')]
    public function test_cada_pagina_abre_con_la_plantilla_nueva_y_sin_publicidad(string $pagina): void
    {
        $html = $this->get($pagina)->assertOk()->getContent();

        $this->assertStringContainsString('class="sitio"', $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'Un solo título principal');
        foreach (['adsbygoogle', 'manosalarte', 'publicidad_', 'juana@ejemplo.cl', 'Hoyo pendiente'] as $fuera) {
            $this->assertStringNotContainsString($fuera, $html);
        }
        // La contraseña de prueba, como palabra: «Subsecretaría» (en Data Valparaíso) no cuenta
        $this->assertDoesNotMatchRegularExpression('/\bsecret\b/', $html);
    }

    public function test_lo_que_no_esta_publicado_no_se_abre(): void
    {
        foreach (['/editorial/editorial-secreta', '/cable-a-tierra/borrador-sobre-escaleras', '/revista/numero-secreto', '/denuncias/hoyo-pendiente'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
    }

    public function test_el_buscador_ignora_tildes_y_no_muestra_borradores(): void
    {
        $this->get('/buscar?q=ESCALERÁS')->assertSee('Escaleras del cerro')
            ->assertDontSee('Borrador sobre escaleras')->assertDontSee('Editorial secreta');
        $this->get('/buscar?q=juana+perez')->assertSee('Escaleras del cerro')->assertSee('Cable visible');
        $this->get('/buscar?q=ana+soto&tipo=entrevistas')->assertSee('Entrevista visible');
        $this->get('/buscar?q=escaleras+inexistente')->assertSee('No encontramos nada');
        $this->get('/buscar?q=' . urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_la_ficha_reune_revista_y_cable_a_tierra(): void
    {
        $this->get($this->columnista->enlace())->assertOk()
            ->assertSee('Escaleras del cerro')->assertSee('Cable visible')->assertDontSee('juana@ejemplo.cl');
    }

    public function test_el_numero_enlaza_el_pdf_y_las_rutas_antiguas_redirigen(): void
    {
        $this->get('/revista/numero-publicado')->assertSee($this->publicada->enlacePdf('download'), false);
        $this->get("/revistas/{$this->publicada->id}/pdf")->assertRedirect($this->publicada->enlacePdf('download'));
        $this->get('/proximos-numeros')->assertStatus(301)->assertRedirect('/revistas-lista');
        $this->get('/contacto')->assertStatus(301)->assertRedirect('/nosotros#contacto');
        foreach (['/juegos', '/juegos/trivia', '/juegos/portle', '/juegos/sopa-letras'] as $juego) {
            $this->get($juego)->assertStatus(301)->assertRedirect('/');
        }
    }

    public function test_sitemap_con_lo_publicado(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        foreach (['/articulo/escaleras-del-cerro', '/cable-a-tierra/cable-visible', '/revista/numero-publicado', '/editorial/editorial-visible', '/denuncias/hoyo-visible', "/columnista/{$this->columnista->id}"] as $ruta) {
            $this->assertStringContainsString("<loc>" . url($ruta) . "</loc>", $xml);
        }
        $this->assertStringNotContainsString('secret', $xml);
        $this->assertStringNotContainsString('borrador', $xml);
        $this->get('/sitemap-noticias.xml')->assertOk()->assertSee('nota-visible');
    }

    public function test_denuncia_se_recibe_o_explica_que_falta(): void
    {
        Queue::fake();
        Storage::fake('local');
        $datos = ['titulo' => 'Luminaria', 'ubicacion' => 'Prat', 'descripcion' => 'Lleva un mes apagada y no se ve nada'];

        $this->postJson('/denuncia', $datos)->assertJsonValidationErrorFor('imagen1');
        $this->post('/denuncia', $datos + ['imagen1' => UploadedFile::fake()->image('f.jpg')])->assertOk();
        Queue::assertPushed(ProcesarDenuncia::class);
    }
}
