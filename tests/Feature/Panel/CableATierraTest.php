<?php

namespace Tests\Feature\Panel;

use App\Models\CableATierra;
use App\Models\Tema;
use App\Models\User;
use App\Support\Columnas;
use App\Support\ContenidoSeguro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

/** El armado de las imágenes dentro del texto es de JS: tests/js/imagenes.test.js */
class CableATierraTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_solo_entra_el_admin(): void
    {
        $cable = $this->cable();
        $this->get('/panel/cable-a-tierra')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/cable-a-tierra')->assertForbidden();
        $this->get("/panel/cable-a-tierra/{$cable->id}")->assertForbidden();
        $this->post('/panel/cable-a-tierra', $this->datos())->assertForbidden();
        $this->post('/panel/cable-a-tierra/imagenes', ['imagen' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos())->assertForbidden();
        $this->delete("/panel/cable-a-tierra/{$cable->id}")->assertForbidden();

        $this->assertSame(1, CableATierra::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_lista_busca_y_filtra(): void
    {
        $this->entrarComoAdmin();
        $this->cable(['titulo' => 'Los ascensores', 'slug' => 'ascensores', 'autor' => 'Ana Soto']);
        $this->cable(['titulo' => 'El mercado', 'slug' => 'mercado', 'publicado' => false]);

        $this->get('/panel/cable-a-tierra')->assertOk()->assertSee('Los ascensores')->assertSee('El mercado')->assertSee('Sin publicar');
        $this->get('/panel/cable-a-tierra?q=Soto')->assertSee('Los ascensores')->assertDontSee('El mercado');
        $this->get('/panel/cable-a-tierra?estado=sin_publicar')->assertSee('El mercado')->assertDontSee('Los ascensores');
        $this->get('/panel')->assertSee(route('panel.cable-a-tierra.index'))->assertDontSee('dashboard-vue/cable');
    }

    public function test_crea_con_autores_portadas_tema_y_video(): void
    {
        $this->entrarComoAdmin();
        $tema = Tema::create(['nombre' => 'Ascensores', 'slug' => 'ascensores']);
        $this->get('/panel/cable-a-tierra/create')->assertOk()->assertSee('Nuevo Cable a Tierra')->assertSee('autores[__i__][nombre]', false);

        $this->post('/panel/cable-a-tierra', $this->datos([
            'autores' => [
                0 => ['nombre' => ' Ana Soto ', 'oficio' => 'Arquitecta', 'foto' => '', 'foto_file' => UploadedFile::fake()->image('ana.jpg')],
                1 => ['nombre' => '', 'oficio' => '', 'foto' => ''],
                4 => ['nombre' => 'Luis Rojas', 'oficio' => '', 'foto' => 'entrevistas/ajena.jpg'],
                5 => ['nombre' => 'Eva Paz', 'oficio' => '', 'foto' => '', 'foto_file' => UploadedFile::fake()->image('eva.jpg')],
            ],
            'imagen' => UploadedFile::fake()->image('celular.jpg'),
            'imagen_desktop' => UploadedFile::fake()->image('ancha.jpg'),
            'video_youtube' => 'https://youtu.be/1GA1rMtMlKU',
            'tema_id' => $tema->id,
        ]))->assertSessionHasNoErrors()->assertRedirect('/panel/cable-a-tierra');

        $cable = CableATierra::sole();
        $this->assertSame(['un-cable', 'Ana Soto, Luis Rojas y Eva Paz', $tema->id, true], [$cable->slug, $cable->autor, $cable->tema_id, $cable->publicado]);
        $this->assertSame(['Ana Soto', 'Luis Rojas', 'Eva Paz'], array_column($cable->autores, 'nombre'));
        $this->assertSame(['Arquitecta', null, null], array_column($cable->autores, 'oficio'));
        $this->assertNull($cable->autores[1]['foto']); // no era de esta columna
        Storage::disk('public')->assertExists([$cable->imagen, $cable->imagen_desktop, $cable->autores[0]['foto'], $cable->autores[2]['foto']]);
        $this->get('/cable-a-tierra/un-cable')->assertOk()->assertSee('Ana Soto')->assertSee('embed/1GA1rMtMlKU', false);
    }

    public function test_sin_autores_firma_el_pionero(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/cable-a-tierra/create')->assertOk()->assertDontSee('name="autores[0][nombre]"', false);
        $this->post('/panel/cable-a-tierra', $this->datos())->assertSessionHasNoErrors();

        $this->get('/panel/cable-a-tierra')->assertSee('El Pionero de Valparaíso');
        $this->get('/cable-a-tierra')->assertOk()->assertSee('Un cable');
        $this->get('/cable-a-tierra/un-cable')->assertOk()
            ->assertSeeInOrder(['Por', 'El Pionero de Valparaíso', 'min de lectura'])
            ->assertDontSee('"@type":"Person"', false);
        $this->get('/columnas')->assertOk()->assertSee('Un cable');

        // No es una persona más entre quienes escriben
        $this->assertCount(1, Columnas::todas());
        $this->assertCount(0, Columnas::porFirma(Columnas::todas()));
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();

        $this->post('/panel/cable-a-tierra', ['autores' => [3 => ['oficio' => 'Arquitecta', 'foto_file' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')]]])
            ->assertSessionHasErrors(['titulo', 'resumen', 'contenido', 'fecha_publicacion', 'autores.3.nombre', 'autores.3.foto_file']);
        $this->post('/panel/cable-a-tierra', $this->datos(['autores' => array_fill(0, 11, ['nombre' => 'Ana'])]))->assertSessionHasErrors('autores');

        $this->assertSame(0, CableATierra::count());
    }

    public function test_despues_de_un_error_conserva_los_autores_y_dice_cual_falta(): void
    {
        $this->entrarComoAdmin();

        $this->from('/panel/cable-a-tierra/create')->followingRedirects()->post('/panel/cable-a-tierra', $this->datos([
            'autores' => [2 => ['nombre' => 'Ana Soto', 'oficio' => ''], 6 => ['nombre' => '', 'oficio' => 'Vecino']],
        ]))
            ->assertSee('Falta completar nombre del autor.')
            ->assertSee('name="autores[2][nombre]" value="Ana Soto"', false)
            ->assertSee('id="autor-6-nombre-error"', false)
            ->assertSee('data-siguiente="7"', false);
    }

    public function test_guardar_sin_cambios_no_toca_nada(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('cable-a-tierra/autores/ana.jpg', 'x');
        $contenido = '<p class="ql-align-justify">Uno<br>dos</p><img src="https://elpionerodv.cl/storage/a.jpg" alt="" style="max-width:100%;">' . "\n" . '<table><tbody><tr><td>Celda</td></tr></tbody></table>';
        $cable = $this->cable([
            'contenido' => $contenido, 'slug' => 'enlace-antiguo', 'autor' => 'Ana Soto', 'publicado' => false,
            'autores' => [['nombre' => 'Ana Soto', 'oficio' => null, 'foto' => 'cable-a-tierra/autores/ana.jpg']],
        ]);

        // El campo lleva el texto intacto y la portada del editor va aparte
        $this->get("/panel/cable-a-tierra/{$cable->id}/edit")->assertOk()
            ->assertSee('name="contenido" value="' . e($contenido) . '"', false)
            ->assertSee('name="autores[0][foto]" value="cable-a-tierra/autores/ana.jpg"', false);

        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos([
            'titulo' => $cable->titulo, 'slug' => $cable->slug, 'resumen' => $cable->resumen, 'fecha_publicacion' => '2026-01-01', 'publicado' => '0',
            'contenido' => str_replace("\n", "\r\n", $contenido), 'autores' => [['nombre' => 'Ana Soto', 'oficio' => '', 'foto' => 'cable-a-tierra/autores/ana.jpg']],
        ]))->assertSessionHasNoErrors();

        $campos = ['titulo', 'slug', 'autor', 'autores', 'resumen', 'contenido', 'publicado', 'imagen', 'video_youtube', 'tema_id'];
        $this->assertEquals($cable->only($campos), $cable->fresh()->only($campos));
        $this->assertSame($contenido, $cable->fresh()->contenido);
        Storage::disk('public')->assertExists('cable-a-tierra/autores/ana.jpg');
    }

    public function test_el_enlace_se_puede_escribir_y_no_se_repite(): void
    {
        $this->entrarComoAdmin();
        $this->cable(['slug' => 'ocupado']);
        $cable = $this->cable(['titulo' => 'Otro', 'slug' => 'antiguo']);

        // Con la dirección a la vista, cambiar el título no la mueve
        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos(['titulo' => 'Título nuevo', 'slug' => 'antiguo']));
        $this->assertSame(['Título nuevo', 'antiguo'], [$cable->fresh()->titulo, $cable->fresh()->slug]);

        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos(['slug' => 'Ñandú en el Cerro']));
        $this->assertSame('nandu-en-el-cerro', $cable->fresh()->slug);

        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos(['slug' => 'ocupado']));
        $this->assertSame('ocupado-2', $cable->fresh()->slug);
    }

    public function test_cambia_las_fotos_de_los_autores_y_borra_las_que_sobran(): void
    {
        $this->entrarComoAdmin();
        $fotos = array_map(fn ($n) => "cable-a-tierra/autores/{$n}.jpg", ['a', 'b', 'c', 'd']);
        foreach ($fotos as $foto) {
            Storage::disk('public')->put($foto, 'x');
        }
        $cable = $this->cable(['autores' => array_map(fn ($foto) => ['nombre' => 'Autor', 'oficio' => null, 'foto' => $foto], $fotos)]);

        // La primera se cambia, la segunda se quita, la tercera sigue y el cuarto autor se va
        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos(['autores' => [
            ['nombre' => 'A', 'foto' => $fotos[0], 'foto_file' => UploadedFile::fake()->image('nueva.jpg')],
            ['nombre' => 'B', 'foto' => $fotos[1], 'quitar_foto' => '1'],
            ['nombre' => 'C', 'foto' => $fotos[2]],
        ]]))->assertSessionHasNoErrors();

        $autores = $cable->fresh()->autores;
        $this->assertSame([null, $fotos[2]], [$autores[1]['foto'], $autores[2]['foto']]);
        Storage::disk('public')->assertExists([$autores[0]['foto'], $fotos[2]]);
        Storage::disk('public')->assertMissing([$fotos[0], $fotos[1], $fotos[3]]);

        // Sin autores también se puede
        $this->put("/panel/cable-a-tierra/{$cable->id}", $this->datos());
        $this->assertSame([null, null], [$cable->fresh()->autores, $cable->fresh()->autor]);
    }

    public function test_sube_imagenes_para_el_texto(): void
    {
        $this->entrarComoAdmin();

        $url = $this->postJson('/panel/cable-a-tierra/imagenes', ['imagen' => UploadedFile::fake()->image('a.jpg')])->assertCreated()->json('url');
        $this->assertStringStartsWith(asset('storage/cable-a-tierra/contenido/'), $url);
        Storage::disk('public')->assertExists('cable-a-tierra/contenido/' . basename($url));

        $this->postJson('/panel/cable-a-tierra/imagenes', ['imagen' => UploadedFile::fake()->image('b.jpg')->size(5121)])->assertJsonValidationErrors('imagen');
        $this->postJson('/panel/cable-a-tierra/imagenes', [])->assertJsonValidationErrors('imagen');

        // Y quedan en el texto al guardar
        $this->post('/panel/cable-a-tierra', $this->datos(['contenido' => "<p>Uno</p><img src=\"{$url}\" alt=\"\"><p onclick=\"x()\">Dos</p>"]));
        $this->assertStringContainsString("src=\"{$url}\"", CableATierra::sole()->contenido);
        $this->assertStringNotContainsString('onclick', CableATierra::sole()->contenido);
    }

    public function test_la_vista_previa_muestra_un_borrador(): void
    {
        $this->entrarComoAdmin();
        $cable = $this->cable(['publicado' => false, 'contenido' => '<p>Uno</p><img src="/storage/a.jpg" alt="">']);

        $this->get("/panel/cable-a-tierra/{$cable->id}")->assertOk()->assertSee('<img src="/storage/a.jpg" alt="">', false)->assertSee('Sin publicar')->assertDontSee('Ver en el sitio');
    }

    public function test_editar_un_texto_no_borra_sus_tablas(): void
    {
        $tabla = '<table><tbody><tr><td data-row="1">Celda</td></tr></tbody></table>';

        $this->assertSame("<p>Uno</p>{$tabla}", ContenidoSeguro::limpiar("<p>Uno</p>{$tabla}"));
    }

    public function test_borra_con_sus_archivos(): void
    {
        $this->entrarComoAdmin();
        $archivos = ['cable-a-tierra/a.jpg', 'cable-a-tierra/b.jpg', 'cable-a-tierra/autores/c.jpg'];
        foreach ($archivos as $archivo) {
            Storage::disk('public')->put($archivo, 'x');
        }
        $cable = $this->cable(['imagen' => $archivos[0], 'imagen_desktop' => $archivos[1], 'autores' => [['nombre' => 'Ana', 'foto' => $archivos[2]]]]);

        $this->delete("/panel/cable-a-tierra/{$cable->id}")->assertRedirect('/panel/cable-a-tierra');

        $this->assertModelMissing($cable);
        Storage::disk('public')->assertMissing($archivos);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function datos(array $datos = []): array
    {
        return $datos + ['titulo' => 'Un cable', 'resumen' => 'De qué trata', 'contenido' => '<p>Texto</p>', 'fecha_publicacion' => '2026-03-01', 'publicado' => '1'];
    }

    private function cable(array $datos = []): CableATierra
    {
        return CableATierra::create($datos + ['titulo' => 'Cable guardado', 'slug' => 'cable-guardado', 'resumen' => 'Resumen', 'contenido' => '<p>Texto</p>', 'fecha_publicacion' => '2026-01-01', 'publicado' => true]);
    }
}
