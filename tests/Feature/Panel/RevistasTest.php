<?php

namespace Tests\Feature\Panel;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\Revista;
use App\Models\Tema;
use App\Models\User;
use App\Notifications\ConvocatoriaRevista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

/** Los correos de convocatoria también se cubren en RevisionColumnasTest */
class RevistasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();
    }

    public function test_solo_entra_el_admin(): void
    {
        $revista = $this->revista();
        $this->get('/panel/revistas')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/revistas')->assertForbidden();
        $this->get('/panel/revistas/create')->assertForbidden();
        $this->get("/panel/revistas/{$revista->id}/edit")->assertForbidden();
        $this->post('/panel/revistas', $this->datos())->assertForbidden();
        $this->put("/panel/revistas/{$revista->id}", $this->datos())->assertForbidden();
        $this->delete("/panel/revistas/{$revista->id}")->assertForbidden();

        $this->assertSame(1, Revista::count());
    }

    public function test_lista_y_busca(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/revistas')->assertOk()->assertSee('Todavía no hay revistas.');

        $puerto = $this->revista(['titulo' => 'El puerto', 'numero' => 3]);
        $cerros = $this->revista(['titulo' => 'Los cerros', 'publicada' => false, 'cierre_columnas' => '2027-02-10']);
        $columnista = Columnista::create(['nombre' => 'Juana']);
        $this->columna($columnista, ['revista_id' => $puerto->id, 'estado' => Articulo::APROBADA]);
        $this->columna($columnista, ['revista_id' => $puerto->id]); // borrador: no se cuenta a la vista, pero igual impide borrar

        $this->get('/panel/revistas')->assertOk()
            ->assertSee('El puerto')->assertSee('Los cerros')->assertSee('Nº 3')->assertSee('Sin publicar')->assertSee('Cierre:')
            ->assertSee(route('panel.columnas.index', ['revista_id' => $puerto->id]), false)->assertSee('1 columna')
            ->assertDontSee('¿Borrar «' . $puerto->titulo)->assertSee('¿Borrar «Los cerros»')
            ->assertSee($puerto->enlace(), false)->assertDontSee($cerros->enlace(), false);
        $this->get('/panel/revistas?q=puerto')->assertSee('El puerto')->assertDontSee('Los cerros');
        $this->get('/panel/revistas?q=nada')->assertSee('Ninguna revista calza');
        $this->get('/panel')->assertSee(route('panel.revistas.index'), false);
    }

    public function test_al_crear_propone_el_numero_que_sigue_y_muestra_el_ultimo(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/revistas/create')->assertOk()->assertViewHas('revista', fn ($r) => $r->numero === 1)->assertDontSee('El último es');

        $this->revista(['titulo' => 'Nueve', 'numero' => 9, 'edicion' => 'Abril 2026', 'publicada' => false]);
        $this->revista(['titulo' => 'Ocho', 'numero' => 8, 'fecha_publicacion' => '2027-01-01']);
        $this->revista(['titulo' => 'Especial', 'numero' => null]);

        $this->get('/panel/revistas/create')->assertViewHas('revista', fn ($r) => $r->numero === 10)
            ->assertSee('value="10"', false)->assertSee('El último es el Nº 9 · Abril 2026 (sin publicar).');
    }

    public function test_crea_con_portada_numero_tema_y_pdf_elegido(): void
    {
        $this->entrarComoAdmin();
        $tema = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);
        Storage::disk('public')->put('Ediciones/EPDV_MAYO.pdf', 'pdf');
        Storage::disk('public')->put('Ediciones/notas.txt', 'x');
        $conCuenta = $this->columnistaConCuenta(['nombre' => 'Con cuenta']);
        Columnista::create(['nombre' => 'Histórico sin cuenta']);

        $this->get('/panel/revistas/create')->assertOk()->assertSee('Nueva revista')
            ->assertSee('value="EPDV_MAYO.pdf"', false)->assertDontSee('notas.txt')
            ->assertSee('Con cuenta')->assertDontSee('Histórico sin cuenta')->assertSee('Transporte');

        $this->post('/panel/revistas', $this->datos([
            'numero' => '10', 'edicion' => 'Enero 2027', 'tema_id' => $tema->id, 'pdf' => 'EPDV_MAYO.pdf',
            'descripcion' => 'El tema', 'publicada' => '0', 'cierre_columnas' => now()->addWeek()->toDateString(),
            'portada' => UploadedFile::fake()->image('tapa.jpg'),
            'convocados_enviado' => '1', 'convocados' => [$conCuenta->columnista->id],
        ]))->assertRedirect('/panel/revistas')->assertSessionHas('status', 'Revista creada. Avisamos la convocatoria por correo a una persona.');

        $revista = Revista::sole();
        $this->assertSame(['numero-diez', 10, 'Enero 2027', $tema->id, 'EPDV_MAYO.pdf', false], [$revista->slug, $revista->numero, $revista->edicion, $revista->tema_id, $revista->pdf, $revista->publicada]);
        Storage::disk('public')->assertExists($revista->portada);
        $this->assertStringStartsWith('portadas/', $revista->portada);
        Notification::assertSentTo($conCuenta, ConvocatoriaRevista::class);
    }

    public function test_no_convoca_por_correo_si_ya_esta_publicada(): void
    {
        $this->entrarComoAdmin();
        $user = $this->columnistaConCuenta();

        $this->followingRedirects()->post('/panel/revistas', $this->datos([
            'publicada' => '1', 'convocados_enviado' => '1', 'convocados' => [$user->columnista->id],
        ]))->assertSee('No se enviaron correos de convocatoria');

        Notification::assertNothingSent();
    }

    public function test_si_el_correo_falla_la_convocatoria_queda_y_se_avisa(): void
    {
        $this->entrarComoAdmin();
        $user = $this->columnistaConCuenta();
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP caído'));

        $this->followingRedirects()->post('/panel/revistas', $this->datos([
            'publicada' => '0', 'convocados_enviado' => '1', 'convocados' => [$user->columnista->id],
        ]))->assertOk()->assertSee('El correo no salió')->assertSee($user->email);

        $this->assertSame(1, Revista::sole()->convocados()->count());
    }

    public function test_se_puede_dejar_sin_convocados(): void
    {
        $this->entrarComoAdmin();
        $user = $this->columnistaConCuenta();
        $revista = $this->revista(['publicada' => false]);
        $revista->convocados()->attach($user->columnista->id);
        $casilla = 'value="' . $user->columnista->id . '" class="';

        $this->get("/panel/revistas/{$revista->id}/edit")->assertOk()->assertSee($casilla, false)->assertSee('checked', false);

        // Tras un error, lo desmarcado sigue desmarcado
        $this->from("/panel/revistas/{$revista->id}/edit")->followingRedirects()
            ->put("/panel/revistas/{$revista->id}", ['titulo' => '', 'publicada' => '0', 'convocados_enviado' => '1'])
            ->assertSee($casilla, false)->assertDontSee('checked', false);

        $this->put("/panel/revistas/{$revista->id}", $this->datos(['convocados_enviado' => '1']))->assertRedirect('/panel/revistas');
        $this->assertSame(0, $revista->convocados()->count());
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();
        $this->revista(['titulo' => 'Número diez', 'numero' => 10]);

        $this->post('/panel/revistas', ['tema_id' => 99, 'portada' => UploadedFile::fake()->create('grande.jpg', 5000, 'image/jpeg')])
            ->assertSessionHasErrors(['titulo', 'fecha_publicacion', 'tema_id', 'portada']);
        $this->post('/panel/revistas', $this->datos(['numero' => 10]))->assertSessionHasErrors([
            'titulo' => 'Ya hay una revista con ese título.',
            'numero' => 'Ya hay una revista con ese número.',
        ]);
        $this->post('/panel/revistas', $this->datos(['titulo' => 'Otra', 'pdf' => '../../.env']))->assertSessionHasErrors('pdf');
        $this->post('/panel/revistas', $this->datos(['titulo' => 'Otra', 'pdf_archivo' => UploadedFile::fake()->create('texto.txt', 1, 'text/plain')]))
            ->assertSessionHasErrors(['pdf_archivo' => 'El archivo tiene que ser un PDF.']);
        $this->assertSame(1, Revista::count());

        $this->from('/panel/revistas/create')->followingRedirects()->post('/panel/revistas', ['descripcion' => 'Lo escrito'])
            ->assertSee('Falta completar título.')->assertSee('>Lo escrito</textarea>', false);
    }

    public function test_guardar_sin_cambios_no_toca_el_enlace_la_descripcion_ni_el_pdf_que_falta(): void
    {
        $this->entrarComoAdmin();
        $revista = $this->revista(['titulo' => 'Vieja', 'slug' => 'enlace-viejo', 'descripcion' => "Uno\nDos", 'pdf' => 'perdido.pdf', 'portada' => 'portadas/tapa.jpg']);

        $this->get("/panel/revistas/{$revista->id}/edit")->assertOk()->assertSee('perdido.pdf (no está en el servidor)');

        $this->put("/panel/revistas/{$revista->id}", $this->datos(['titulo' => 'Vieja', 'descripcion' => "Uno\r\nDos", 'pdf' => 'perdido.pdf']))
            ->assertRedirect('/panel/revistas')->assertSessionHasNoErrors();

        $revista->refresh();
        $this->assertSame(['enlace-viejo', "Uno\nDos", 'perdido.pdf', 'portadas/tapa.jpg', true], [$revista->slug, $revista->descripcion, $revista->pdf, $revista->portada, $revista->publicada]);
    }

    public function test_edita_reemplaza_la_portada_y_sube_un_pdf_sin_pisar_otro(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('portadas/vieja.jpg', 'x');
        Storage::disk('public')->put('Ediciones/enero_2027.pdf', 'anterior');
        $revista = $this->revista(['portada' => 'portadas/vieja.jpg', 'pdf' => 'enero_2027.pdf']);

        $this->put("/panel/revistas/{$revista->id}", $this->datos([
            'titulo' => 'Otro título',
            'pdf' => 'enero_2027.pdf',
            'pdf_archivo' => UploadedFile::fake()->create('Enero 2027.pdf', 100, 'application/pdf'),
            'portada' => UploadedFile::fake()->image('nueva.png'),
        ]))->assertRedirect('/panel/revistas')->assertSessionHasNoErrors();

        $revista->refresh();
        $this->assertSame(['otro-titulo', 'enero_2027_2.pdf'], [$revista->slug, $revista->pdf]);
        Storage::disk('public')->assertExists(['Ediciones/enero_2027.pdf', 'Ediciones/enero_2027_2.pdf', $revista->portada]);
        Storage::disk('public')->assertMissing('portadas/vieja.jpg');
    }

    public function test_borra_con_su_portada(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('portadas/tapa.jpg', 'x');
        $revista = $this->revista(['portada' => 'portadas/tapa.jpg']);

        $this->delete("/panel/revistas/{$revista->id}")->assertRedirect('/panel/revistas')->assertSessionHas('status');

        $this->assertModelMissing($revista);
        Storage::disk('public')->assertMissing('portadas/tapa.jpg');
    }

    public function test_no_borra_una_revista_con_columnas_ni_con_borradores(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('portadas/tapa.jpg', 'x');
        $revista = $this->revista(['portada' => 'portadas/tapa.jpg']);
        $borrador = $this->columna(Columnista::create(['nombre' => 'Juana Pérez']), ['revista_id' => $revista->id]);

        $this->get("/panel/revistas/{$revista->id}/edit")->assertSee('no se puede borrar')->assertDontSee('¿Borrar «');
        $this->followingRedirects()->delete("/panel/revistas/{$revista->id}")->assertOk()->assertSee('No se borró');

        $this->assertModelExists($revista);
        $this->assertModelExists($borrador);
        Storage::disk('public')->assertExists('portadas/tapa.jpg');
    }

    public function test_una_revista_nueva_parte_sin_publicar(): void
    {
        $this->entrarComoAdmin();

        $html = $this->get('/panel/revistas/create')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input type="checkbox" name="publicada"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input type="checkbox" name="publicada"[^>]*checked/', $html);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function datos(array $datos = []): array
    {
        return $datos + ['titulo' => 'Número diez', 'fecha_publicacion' => '2027-01-31'];
    }
}
