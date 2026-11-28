<?php

namespace Tests\Feature;

use App\Models\Articulo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicacionColumnasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::fake(); // Pindoor (lugares y panoramas) sin red
    }

    public function test_solo_se_ven_las_aprobadas(): void
    {
        $columnista = $this->columnistaConCuenta()->columnista;
        $borrador = $this->columna($columnista, ['titulo' => 'Columna en borrador']);
        $enviada = $this->columna($columnista, ['titulo' => 'Columna en revision', 'estado' => Articulo::ENVIADA]);
        $aprobada = $this->columna($columnista, ['titulo' => 'Columna aprobada libre', 'estado' => Articulo::APROBADA]);

        $this->get('/columnas')->assertOk()
            ->assertSee('Columna aprobada libre')
            ->assertDontSee('Columna en borrador')
            ->assertDontSee('Columna en revision');

        $this->get("/articulo/{$aprobada->slug}")->assertOk();
        $this->get("/articulo/{$borrador->slug}")->assertNotFound();
        $this->get("/articulo/{$enviada->slug}")->assertNotFound();

        $this->get("/columnista/{$columnista->id}")->assertOk()
            ->assertSee('Columna aprobada libre')->assertDontSee('Columna en borrador');

        $this->get('/buscar?q=Columna')->assertOk()
            ->assertSee('Columna aprobada libre')->assertDontSee('Columna en revision');
    }

    public function test_las_de_un_numero_salen_cuando_se_publica_la_revista(): void
    {
        $columnista = $this->columnistaConCuenta()->columnista;
        $revista = $this->revista(['titulo' => 'Numero de diciembre', 'publicada' => false]);
        $articulo = $this->columna($columnista, ['titulo' => 'Columna del numero', 'estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);

        $this->get("/articulo/{$articulo->slug}")->assertNotFound();
        $this->get('/columnas')->assertDontSee('Columna del numero');
        $this->get("/revista/{$revista->slug}")->assertNotFound();
        $this->get('/revistas-lista')->assertDontSee('Numero de diciembre');

        $revista->update(['publicada' => true]);

        $this->get("/articulo/{$articulo->slug}")->assertOk();
        $this->get('/columnas')->assertSee('Columna del numero');
        $this->get("/revista/{$revista->slug}")->assertOk()->assertSee('Columna del numero');
    }

    public function test_la_portada_no_destaca_columnas_sin_publicar(): void
    {
        $columnista = $this->columnistaConCuenta()->columnista;
        $publicada = $this->revista(['titulo' => 'Numero publicado']);
        $this->columna($columnista, ['titulo' => 'Columna visible', 'estado' => Articulo::APROBADA, 'revista_id' => $publicada->id]);
        $this->columna($columnista, ['titulo' => 'Columna escondida', 'estado' => Articulo::ENVIADA, 'revista_id' => $publicada->id]);

        $this->get('/')->assertOk()->assertDontSee('Columna escondida');
    }
}
