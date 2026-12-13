<?php

namespace Tests\Feature\Panel;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

/** Listado y formulario de columnas; la revisión está en RevisionColumnasTest */
class ColumnasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private Columnista $columnista;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->columnista = Columnista::create(['nombre' => 'Juana Pérez']);
    }

    public function test_solo_entra_el_admin(): void
    {
        $columna = $this->columna($this->columnista, ['estado' => Articulo::ENVIADA]);
        $this->get('/panel/columnas')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/columnas')->assertForbidden();
        $this->get('/panel/columnas/create')->assertForbidden();
        $this->get("/panel/columnas/{$columna->id}")->assertForbidden();
        $this->get("/panel/columnas/{$columna->id}/edit")->assertForbidden();
        $this->post('/panel/columnas', $this->datos())->assertForbidden();
        $this->put("/panel/columnas/{$columna->id}", $this->datos())->assertForbidden();
        $this->post("/panel/columnas/{$columna->id}/aprobar")->assertForbidden();
        $this->post("/panel/columnas/{$columna->id}/devolver", ['nota_editor' => 'x'])->assertForbidden();
        $this->delete("/panel/columnas/{$columna->id}")->assertForbidden();

        $this->assertSame(1, Articulo::count());
        $this->assertSame(Articulo::ENVIADA, $columna->fresh()->estado);
    }

    public function test_lista_con_las_enviadas_primero_y_filtra(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/columnas')->assertOk()->assertSee('Todavía no hay columnas.');
        $this->get('/panel/columnas?estado=enviada')->assertSee('No hay columnas esperando revisión.');

        $otro = Columnista::create(['nombre' => 'Pedro Soto']);
        $revista = $this->revista(['titulo' => 'Número del puerto', 'publicada' => false]);
        $enviada = $this->columna($this->columnista, ['titulo' => 'El ascensor vuelve', 'estado' => Articulo::ENVIADA]);
        $this->travel(1)->minutes();
        $this->columna($otro, ['titulo' => 'Feria del libro', 'estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);
        $this->columna($otro, ['titulo' => 'A medio escribir']);

        $titulos = fn (string $filtros) => $this->get("/panel/columnas{$filtros}")->assertOk()->viewData('columnas')->pluck('titulo')->all();

        $this->assertSame(['El ascensor vuelve', 'Feria del libro'], $titulos(''));
        $this->assertSame(['A medio escribir'], $titulos('?estado=borrador'));
        $this->assertSame(['El ascensor vuelve', 'Feria del libro'], $titulos('?estado=cualquiera'));
        $this->assertSame(['Feria del libro'], $titulos("?revista_id={$revista->id}"));
        $this->assertSame(['El ascensor vuelve'], $titulos('?revista_id=libre'));
        $this->assertSame(['Feria del libro'], $titulos("?columnista_id={$otro->id}"));
        $this->assertSame(['El ascensor vuelve'], $titulos('?q=ascensor'));
        $this->assertSame(['El ascensor vuelve'], $titulos('?q=Juana'));
        $this->assertSame([], $titulos('?q=nada'));

        $this->get('/panel/columnas?q=nada')->assertSee('Ninguna columna calza');
        $this->get('/panel/columnas')
            ->assertSee(route('panel.columnas.show', $enviada), false)->assertSee('Revisar')
            ->assertSee('Aprobada · espera el número')
            ->assertDontSee($enviada->enlace(), false);
        $this->get('/panel')->assertSee(e(route('panel.columnas.index', ['estado' => 'enviada'])), false);
    }

    public function test_crea_para_un_numero_y_con_tema(): void
    {
        $this->entrarComoAdmin();
        $revista = $this->revista();
        $tema = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);

        $this->get('/panel/columnas/create')->assertOk()->assertSee('Nueva columna')->assertSee('Juana Pérez')->assertSee('Transporte');

        $this->post('/panel/columnas', $this->datos(['revista_id' => $revista->id, 'tema_id' => $tema->id]))
            ->assertRedirect('/panel/columnas')->assertSessionHas('status');

        $columna = Articulo::sole();
        $this->assertSame(['una-columna', $revista->id, $tema->id], [$columna->slug, $columna->revista_id, $columna->tema_id]);
        $this->assertNotNull($columna->aprobada_at);
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();
        $this->columna($this->columnista, ['titulo' => 'Una columna']);

        $this->post('/panel/columnas', ['revista_id' => 99, 'tema_id' => 99])
            ->assertSessionHasErrors(['titulo', 'contenido', 'columnista_id', 'revista_id', 'tema_id']);
        $this->post('/panel/columnas', $this->datos())->assertSessionHasErrors(['titulo' => 'Ya hay una columna con ese título.']);
        $this->assertSame(1, Articulo::count());

        $this->from('/panel/columnas/create')->followingRedirects()->post('/panel/columnas', ['contenido' => '<p>Lo escrito</p>'])
            ->assertSee('Falta completar columnista.')->assertSee('value="&lt;p&gt;Lo escrito&lt;/p&gt;"', false);
    }

    public function test_guardar_sin_cambios_no_toca_el_texto_el_enlace_ni_el_estado(): void
    {
        $this->entrarComoAdmin();
        $texto = '<p style="color:red">Antiguo</p>' . "\n" . '<table><tr><td>Celda</td></tr></table>';
        $columna = $this->columna($this->columnista, ['titulo' => 'Vieja', 'contenido' => $texto, 'estado' => Articulo::ENVIADA]);
        $columna->update(['slug' => 'enlace-antiguo']);

        $this->get("/panel/columnas/{$columna->id}/edit")->assertOk()->assertSee('value="' . e($texto) . '"', false);
        $this->put("/panel/columnas/{$columna->id}", $this->datos(['titulo' => 'Vieja', 'contenido' => str_replace("\n", "\r\n", $texto)]))
            ->assertRedirect('/panel/columnas')->assertSessionHasNoErrors();

        $columna->refresh();
        $this->assertSame($texto, $columna->contenido);
        $this->assertSame(['enlace-antiguo', Articulo::ENVIADA], [$columna->slug, $columna->estado]);
    }

    public function test_edita(): void
    {
        $this->entrarComoAdmin();
        $revista = $this->revista();
        $columna = $this->columna($this->columnista, ['estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);

        $this->put("/panel/columnas/{$columna->id}", $this->datos([
            'titulo' => 'Otro título',
            'contenido' => '<p>Nuevo</p><script>x</script>',
            'revista_id' => '',
        ]))->assertRedirect('/panel/columnas');

        $columna->refresh();
        $this->assertSame(['otro-titulo', '<p>Nuevo</p>', null], [$columna->slug, $columna->contenido, $columna->revista_id]);
        $this->assertSame(Articulo::APROBADA, $columna->estado);
        Notification::assertNothingSent();
    }

    public function test_borra(): void
    {
        $this->entrarComoAdmin();
        $columna = $this->columna($this->columnista, ['estado' => Articulo::APROBADA]);

        $this->delete("/panel/columnas/{$columna->id}")->assertRedirect('/panel/columnas')->assertSessionHas('status');

        $this->assertModelMissing($columna);
    }

    public function test_portada_resumen_y_video(): void
    {
        Storage::fake('public');
        $this->entrarComoAdmin();
        $this->get('/panel/columnas/create')->assertOk()->assertSee('name="imagen_desktop"', false)->assertSee('data-galeria', false);

        $this->post('/panel/columnas', $this->datos([
            'resumen' => 'De qué trata', 'video_youtube' => 'https://youtu.be/1GA1rMtMlKU',
            'imagen' => UploadedFile::fake()->image('a.jpg'), 'imagen_desktop' => UploadedFile::fake()->image('b.jpg'),
        ]))->assertSessionHasNoErrors();
        $columna = Articulo::sole();
        Storage::disk('public')->assertExists([$columna->imagen, $columna->imagen_desktop]);
        $this->get("/panel/columnas/{$columna->id}")->assertOk()->assertSee('De qué trata');
        $this->get($columna->enlace())->assertOk()->assertSee('embed/1GA1rMtMlKU', false);

        // Sin elegir otra, queda la actual
        $this->put("/panel/columnas/{$columna->id}", $this->datos(['imagen' => UploadedFile::fake()->image('c.jpg')]))->assertSessionHasNoErrors();
        $nueva = $columna->fresh();
        Storage::disk('public')->assertMissing($columna->imagen)->assertExists([$nueva->imagen, $columna->imagen_desktop]);

        $this->post('/panel/columnas', $this->datos(['titulo' => 'Otra', 'imagen' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]))->assertSessionHasErrors('imagen');

        $this->delete("/panel/columnas/{$columna->id}");
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function datos(array $datos = []): array
    {
        return $datos + ['titulo' => 'Una columna', 'contenido' => '<p>Texto</p>', 'columnista_id' => $this->columnista->id];
    }
}
