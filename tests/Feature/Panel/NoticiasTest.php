<?php

namespace Tests\Feature\Panel;

use App\Models\Noticia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class NoticiasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_solo_entra_el_admin(): void
    {
        $noticia = $this->noticia();
        $this->get('/panel/noticias')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/noticias')->assertForbidden();
        $this->get('/panel/noticias/create')->assertForbidden();
        $this->post('/panel/noticias', $this->datos())->assertForbidden();
        $this->put("/panel/noticias/{$noticia->id}", $this->datos())->assertForbidden();
        $this->delete("/panel/noticias/{$noticia->id}")->assertForbidden();

        $this->assertSame(1, Noticia::count());
    }

    public function test_lista_y_busca(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/noticias')->assertOk()->assertSee('Todavía no hay noticias.');

        $this->noticia(['titulo' => 'El ascensor vuelve', 'slug' => 'ascensor']);
        $this->noticia(['titulo' => 'Feria del libro', 'slug' => 'feria']);

        $this->get('/panel/noticias')->assertSee('El ascensor vuelve')->assertSee('Feria del libro')->assertSee('/panel/noticias/create', false);
        $this->get('/panel/noticias?q=ascensor')->assertSee('El ascensor vuelve')->assertDontSee('Feria del libro');
        $this->get('/panel/noticias?q=nada')->assertSee('Ninguna noticia calza');
        $this->get('/panel')->assertSee(route('panel.noticias.index'), false);
    }

    public function test_crea_con_imagen(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/noticias/create')->assertOk()->assertSee('Nueva noticia');

        $this->post('/panel/noticias', $this->datos([
            'cuerpo' => '<p>Hola</p><script>alert(1)</script>',
            'imagen' => UploadedFile::fake()->image('foto.jpg'),
        ]))->assertRedirect('/panel/noticias')->assertSessionHas('status');

        $noticia = Noticia::sole();
        $this->assertSame('una-noticia', $noticia->slug);
        $this->assertSame('<p>Hola</p>', $noticia->cuerpo);
        Storage::disk('public')->assertExists($noticia->imagen);
        $this->assertStringStartsWith('noticias/', $noticia->imagen);
    }

    public function test_un_titulo_repetido_recibe_otro_enlace(): void
    {
        $this->entrarComoAdmin();
        $this->post('/panel/noticias', $this->datos())->assertRedirect();
        $this->post('/panel/noticias', $this->datos())->assertRedirect();

        $this->assertSame(['una-noticia', 'una-noticia-2'], Noticia::orderBy('id')->pluck('slug')->all());
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();

        $this->post('/panel/noticias', ['imagen' => UploadedFile::fake()->create('grande.jpg', 3000, 'image/jpeg')])
            ->assertSessionHasErrors(['titulo', 'cuerpo', 'fecha_publicacion', 'imagen']);
        $this->assertSame(0, Noticia::count());

        $this->from('/panel/noticias/create')->followingRedirects()->post('/panel/noticias', ['resumen' => 'Lo escrito'])
            ->assertSee('Falta completar título.')->assertSee('>Lo escrito</textarea>', false);
    }

    public function test_guardar_sin_cambios_no_toca_el_texto_ni_el_enlace(): void
    {
        $this->entrarComoAdmin();
        $cuerpo = '<h1 style="color:red">Antiguo</h1>' . "\n" . '<table><tr><td>Celda</td></tr></table>';
        $noticia = $this->noticia(['cuerpo' => $cuerpo, 'slug' => 'enlace-antiguo']);

        $this->get("/panel/noticias/{$noticia->id}/edit")->assertOk()->assertSee('value="' . e($cuerpo) . '"', false);
        $this->put("/panel/noticias/{$noticia->id}", $this->datos(['titulo' => $noticia->titulo, 'cuerpo' => str_replace("\n", "\r\n", $cuerpo)]))
            ->assertRedirect('/panel/noticias');

        $noticia->refresh();
        $this->assertSame($cuerpo, $noticia->cuerpo);
        $this->assertSame('enlace-antiguo', $noticia->slug);
    }

    public function test_edita_y_reemplaza_la_imagen(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('noticias/vieja.jpg', 'x');
        $noticia = $this->noticia(['imagen' => 'noticias/vieja.jpg']);

        // Sin elegir otra imagen, queda la que estaba
        $this->put("/panel/noticias/{$noticia->id}", $this->datos(['titulo' => 'Otro título']))->assertRedirect();
        $this->assertSame(['noticias/vieja.jpg', 'otro-titulo'], [$noticia->refresh()->imagen, $noticia->slug]);

        $this->put("/panel/noticias/{$noticia->id}", $this->datos([
            'cuerpo' => '<h1>Título</h1><p>Nuevo</p>',
            'imagen' => UploadedFile::fake()->image('nueva.png'),
        ]))->assertRedirect();

        $noticia->refresh();
        $this->assertSame('<h2>Título</h2><p>Nuevo</p>', $noticia->cuerpo);
        Storage::disk('public')->assertExists($noticia->imagen);
        Storage::disk('public')->assertMissing('noticias/vieja.jpg');
    }

    public function test_borra_con_su_imagen(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('noticias/foto.jpg', 'x');
        $noticia = $this->noticia(['imagen' => 'noticias/foto.jpg']);

        $this->delete("/panel/noticias/{$noticia->id}")->assertRedirect('/panel/noticias');

        $this->assertModelMissing($noticia);
        Storage::disk('public')->assertMissing('noticias/foto.jpg');
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function datos(array $datos = []): array
    {
        return $datos + ['titulo' => 'Una noticia', 'cuerpo' => '<p>Texto</p>', 'fecha_publicacion' => '2026-03-01'];
    }

    private function noticia(array $datos = []): Noticia
    {
        return Noticia::create($datos + ['titulo' => 'Noticia guardada', 'slug' => 'noticia-guardada', 'cuerpo' => '<p>Texto</p>', 'fecha_publicacion' => '2026-01-01']);
    }
}
