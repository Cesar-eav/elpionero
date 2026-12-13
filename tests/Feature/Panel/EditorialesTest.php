<?php

namespace Tests\Feature\Panel;

use App\Models\Editorial;
use App\Models\Revista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class EditorialesTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private Revista $numero;

    protected function setUp(): void
    {
        parent::setUp();
        $this->numero = $this->revista(['titulo' => 'Número de marzo']);
    }

    public function test_solo_entra_el_admin(): void
    {
        $editorial = $this->editorial();
        $this->get('/panel/editoriales')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/editoriales')->assertForbidden();
        $this->post('/panel/editoriales', $this->datos())->assertForbidden();
        $this->put("/panel/editoriales/{$editorial->id}", $this->datos())->assertForbidden();
        $this->delete("/panel/editoriales/{$editorial->id}")->assertForbidden();

        $this->assertSame(1, Editorial::count());
    }

    public function test_lista_busca_y_filtra_por_numero(): void
    {
        $this->entrarComoAdmin();
        $otro = $this->revista(['titulo' => 'Número de abril', 'publicada' => false]);
        $this->editorial(['titulo' => 'Sobre escaleras', 'slug' => 'escaleras']);
        $this->editorial(['titulo' => 'Sobre ascensores', 'slug' => 'ascensores', 'revista_id' => $otro->id]);

        $this->get('/panel/editoriales')->assertOk()->assertSee('Sobre escaleras')->assertSee('Sobre ascensores')
            ->assertSee('Número sin publicar')
            // La de un número sin publicar no se puede ver en el sitio
            ->assertSee(url('editorial/escaleras'), false)->assertDontSee(url('editorial/ascensores'), false);
        $this->get('/panel/editoriales?q=escaleras')->assertSee('Sobre escaleras')->assertDontSee('Sobre ascensores');
        $this->get("/panel/editoriales?revista_id={$otro->id}")->assertSee('Sobre ascensores')->assertDontSee('Sobre escaleras');
    }

    public function test_crea_y_no_repite_el_enlace(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/editoriales/create')->assertOk()->assertSee('Número de marzo');

        $this->post('/panel/editoriales', $this->datos())->assertRedirect('/panel/editoriales');
        // Distinto título que da el mismo enlace
        $this->post('/panel/editoriales', $this->datos(['titulo' => '¡Una editorial!']))->assertRedirect('/panel/editoriales');

        $this->assertSame(['una-editorial', 'una-editorial-2'], Editorial::orderBy('id')->pluck('slug')->all());
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();
        $this->editorial(['titulo' => 'Una editorial']);

        $this->post('/panel/editoriales', [])->assertSessionHasErrors(['titulo', 'revista_id', 'contenido']);
        $this->post('/panel/editoriales', $this->datos(['revista_id' => 999]))->assertSessionHasErrors(['titulo', 'revista_id']);

        $this->assertSame(1, Editorial::count());
    }

    public function test_edita_y_conserva_el_enlace_si_no_cambia_el_titulo(): void
    {
        $this->entrarComoAdmin();
        $contenido = '<table><tr><td>Celda</td></tr></table>';
        $editorial = $this->editorial(['contenido' => $contenido, 'slug' => 'enlace-antiguo']);

        $this->get("/panel/editoriales/{$editorial->id}/edit")->assertOk()->assertSee('value="' . e($contenido) . '"', false);
        $this->put("/panel/editoriales/{$editorial->id}", $this->datos(['titulo' => $editorial->titulo, 'contenido' => $contenido]))->assertRedirect();
        $editorial->refresh();
        $this->assertSame([$contenido, 'enlace-antiguo'], [$editorial->contenido, $editorial->slug]);

        $this->put("/panel/editoriales/{$editorial->id}", $this->datos(['titulo' => 'Título nuevo', 'contenido' => '<p>Nuevo</p>']))->assertRedirect();
        $editorial->refresh();
        $this->assertSame(['<p>Nuevo</p>', 'titulo-nuevo'], [$editorial->contenido, $editorial->slug]);
    }

    public function test_borra(): void
    {
        $this->entrarComoAdmin();
        $editorial = $this->editorial();

        $this->delete("/panel/editoriales/{$editorial->id}")->assertRedirect('/panel/editoriales');

        $this->assertModelMissing($editorial);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function datos(array $datos = []): array
    {
        return $datos + ['titulo' => 'Una editorial', 'revista_id' => $this->numero->id, 'contenido' => '<p>Texto</p>'];
    }

    private function editorial(array $datos = []): Editorial
    {
        return Editorial::create($datos + ['titulo' => 'Editorial guardada', 'slug' => 'editorial-guardada', 'revista_id' => $this->numero->id, 'contenido' => '<p>Texto</p>']);
    }
}
