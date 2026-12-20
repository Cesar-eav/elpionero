<?php

namespace Tests\Feature\Panel;

use App\Models\Entrevista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class EntrevistasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_solo_entra_el_admin(): void
    {
        $entrevista = $this->entrevista();
        $this->get('/panel/entrevistas')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/entrevistas')->assertForbidden();
        $this->post('/panel/entrevistas', $this->datos())->assertForbidden();
        $this->put("/panel/entrevistas/{$entrevista->id}", $this->datos())->assertForbidden();
        $this->delete("/panel/entrevistas/{$entrevista->id}")->assertForbidden();

        $this->assertSame(1, Entrevista::count());
    }

    public function test_lista_y_busca(): void
    {
        $this->entrarComoAdmin();
        $this->entrevista(['titulo' => 'Los cerros', 'slug' => 'cerros', 'entrevistado' => 'Ana Soto']);
        $this->entrevista(['titulo' => 'El puerto', 'slug' => 'puerto', 'entrevistado' => 'Luis Rojas']);

        $this->get('/panel/entrevistas')->assertOk()->assertSee('Los cerros')->assertSee('El puerto');
        $this->get('/panel/entrevistas?q=Soto')->assertSee('Los cerros')->assertDontSee('El puerto');
    }

    public function test_crea_con_las_dos_imagenes(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/entrevistas/create')->assertOk()->assertSee('Nueva entrevista');

        $this->post('/panel/entrevistas', $this->datos([
            'imagen' => UploadedFile::fake()->image('celular.jpg'),
            'imagen_desktop' => UploadedFile::fake()->image('ancha.jpg'),
        ]))->assertRedirect('/panel/entrevistas');

        $entrevista = Entrevista::sole();
        $this->assertSame('una-entrevista', $entrevista->slug);
        Storage::disk('public')->assertExists($entrevista->imagen);
        Storage::disk('public')->assertExists($entrevista->imagen_desktop);
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();

        $this->post('/panel/entrevistas', ['imagen_desktop' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['titulo', 'entrevistado', 'contenido', 'fecha_publicacion', 'imagen_desktop']);

        $this->assertSame(0, Entrevista::count());
    }

    public function test_edita_sin_perder_el_texto_el_enlace_ni_la_otra_imagen(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('entrevistas/a.jpg', 'x');
        Storage::disk('public')->put('entrevistas/b.jpg', 'x');
        $contenido = '<p class="ql-align-justify" style="color:red">Texto antiguo</p>';
        $entrevista = $this->entrevista(['contenido' => $contenido, 'slug' => 'enlace-antiguo', 'imagen' => 'entrevistas/a.jpg', 'imagen_desktop' => 'entrevistas/b.jpg']);

        $this->get("/panel/entrevistas/{$entrevista->id}/edit")->assertOk()->assertSee('value="2026-01-01"', false);
        $this->put("/panel/entrevistas/{$entrevista->id}", $this->datos([
            'titulo' => $entrevista->titulo,
            'contenido' => $contenido,
            'imagen' => UploadedFile::fake()->image('nueva.jpg'),
        ]))->assertRedirect();

        $entrevista->refresh();
        $this->assertSame([$contenido, 'enlace-antiguo', 'entrevistas/b.jpg'], [$entrevista->contenido, $entrevista->slug, $entrevista->imagen_desktop]);
        Storage::disk('public')->assertExists($entrevista->imagen);
        Storage::disk('public')->assertMissing('entrevistas/a.jpg');
    }

    public function test_guarda_las_ideas_clave_sin_las_vacias(): void
    {
        $this->entrarComoAdmin();

        $this->post('/panel/entrevistas', $this->datos(['ideas_clave' => ['  El puerto primero ', '', 'Los cerros también']]))->assertRedirect('/panel/entrevistas');
        $entrevista = Entrevista::sole();
        $this->assertSame(['El puerto primero', 'Los cerros también'], $entrevista->ideas_clave);

        $this->get("/panel/entrevistas/{$entrevista->id}/edit")->assertSee('value="Los cerros también"', false);

        $this->put("/panel/entrevistas/{$entrevista->id}", $this->datos(['titulo' => $entrevista->titulo, 'ideas_clave' => ['', '', '']]))->assertRedirect();
        $this->assertNull($entrevista->refresh()->ideas_clave);
    }

    public function test_las_ideas_clave_son_opcionales_y_hasta_tres(): void
    {
        $this->entrarComoAdmin();
        $antigua = $this->entrevista();

        $this->put("/panel/entrevistas/{$antigua->id}", $this->datos(['titulo' => $antigua->titulo]))->assertSessionHasNoErrors();
        $this->assertNull($antigua->refresh()->ideas_clave);

        $this->post('/panel/entrevistas', $this->datos(['ideas_clave' => ['a', 'b', 'c', 'd']]))->assertSessionHasErrors('ideas_clave');
        $this->post('/panel/entrevistas', $this->datos(['ideas_clave' => [str_repeat('a', 301)]]))->assertSessionHasErrors('ideas_clave.0');
        $this->assertSame(1, Entrevista::count());
    }

    public function test_borra_con_sus_imagenes(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('entrevistas/a.jpg', 'x');
        Storage::disk('public')->put('entrevistas/b.jpg', 'x');
        $entrevista = $this->entrevista(['imagen' => 'entrevistas/a.jpg', 'imagen_desktop' => 'entrevistas/b.jpg']);

        $this->delete("/panel/entrevistas/{$entrevista->id}")->assertRedirect('/panel/entrevistas');

        $this->assertModelMissing($entrevista);
        Storage::disk('public')->assertMissing(['entrevistas/a.jpg', 'entrevistas/b.jpg']);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function datos(array $datos = []): array
    {
        return $datos + ['titulo' => 'Una entrevista', 'entrevistado' => 'Ana Soto', 'contenido' => '<p>Texto</p>', 'fecha_publicacion' => '2026-03-01'];
    }

    private function entrevista(array $datos = []): Entrevista
    {
        return Entrevista::create($datos + ['titulo' => 'Entrevista guardada', 'slug' => 'entrevista-guardada', 'entrevistado' => 'Luis Rojas', 'contenido' => '<p>Texto</p>', 'fecha_publicacion' => '2026-01-01']);
    }
}
