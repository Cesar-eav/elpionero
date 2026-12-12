<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Models\Tema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Portada, columna y temas del sitio rediseñado */
class PortadaTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private Columnista $columnista;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::fake();
        $this->columnista = Columnista::create(['nombre' => 'Juana Pérez', 'email' => 'juana@ejemplo.cl', 'bio' => 'Vecina del cerro Cordillera']);
    }

    private function cable(array $datos): CableATierra
    {
        return CableATierra::create($datos + [
            'slug' => \Illuminate\Support\Str::slug($datos['titulo']),
            'resumen' => 'Resumen de la columna',
            'contenido' => '<p>Texto</p>',
            'fecha_publicacion' => '2026-10-01',
            'publicado' => true,
        ]);
    }

    public function test_la_portada_mezcla_cable_a_tierra_y_revista_por_fecha(): void
    {
        $vieja = $this->revista(['titulo' => 'Numero viejo', 'fecha_publicacion' => '2025-05-31']);
        $nueva = $this->revista(['titulo' => 'Numero nuevo', 'fecha_publicacion' => '2026-11-30']);
        $this->columna($this->columnista, ['titulo' => 'De mayo', 'estado' => Articulo::APROBADA, 'revista_id' => $vieja->id]);
        $this->cable(['titulo' => 'De octubre']);
        $this->columna($this->columnista, ['titulo' => 'De noviembre', 'estado' => Articulo::APROBADA, 'revista_id' => $nueva->id]);
        $this->cable(['titulo' => 'Cable sin publicar', 'publicado' => false]);

        foreach (['/', '/columnas'] as $pagina) {
            $this->get($pagina)->assertOk()
                ->assertSeeInOrder(['De noviembre', 'De octubre', 'De mayo'])
                ->assertDontSee('Cable sin publicar');
        }
    }

    public function test_la_portada_funciona_sin_contenido(): void
    {
        $this->get('/')->assertOk()->assertSee('La revista del Puerto');
        $this->get('/columnas')->assertOk();
        $this->get('/temas')->assertOk();
        $this->get('/firmas')->assertOk();
    }

    public function test_la_columna_lleva_metadatos_y_autoria(): void
    {
        $columna = $this->columna($this->columnista, ['titulo' => 'Muros "vivos"', 'estado' => Articulo::APROBADA, 'contenido' => '<p>Primer párrafo del texto.</p>']);

        $this->get($columna->enlace())->assertOk()
            ->assertSee('<meta name="description" content="Primer párrafo del texto.">', false)
            ->assertSee('<meta property="og:title" content="Muros &quot;vivos&quot;">', false)
            ->assertSee('"@type":"OpinionNewsArticle"', false)
            ->assertSee('"name":"Juana Pérez"', false)
            ->assertSee('Vecina del cerro Cordillera')
            ->assertDontSee('juana@ejemplo.cl');
    }

    public function test_el_tema_se_hereda_de_la_revista_y_se_puede_cambiar(): void
    {
        $ascensores = Tema::create(['nombre' => 'Ascensores', 'slug' => 'ascensores']);
        $transporte = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);
        $revista = $this->revista(['tema_id' => $ascensores->id]);

        $this->columna($this->columnista, ['titulo' => 'Hereda el tema', 'estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);
        $propia = $this->columna($this->columnista, ['titulo' => 'Con tema propio', 'estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);
        $propia->update(['tema_id' => $transporte->id]);
        $this->columna($this->columnista, ['titulo' => 'Todavia en borrador', 'revista_id' => $revista->id]);

        $this->get('/tema/ascensores')->assertOk()
            ->assertSee('Hereda el tema')->assertDontSee('Con tema propio')->assertDontSee('Todavia en borrador');
        $this->get('/tema/transporte')->assertSee('Con tema propio');
        $this->get('/tema/no-existe')->assertNotFound();
    }

    public function test_suscribirse_dos_veces_avisa(): void
    {
        $this->post('/newsletter', ['email' => 'a@ejemplo.cl'])->assertSessionHasNoErrors();
        $this->from('/')->post('/newsletter', ['email' => 'a@ejemplo.cl'])
            ->assertSessionHasErrorsIn('suscripcion', ['email' => 'Este correo ya está suscrito.']);
    }
}
