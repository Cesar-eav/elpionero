<?php

namespace Tests\Feature;

use App\Models\Articulo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EscribirTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.telegram.token' => 'TOKEN', 'services.telegram.chat_id' => '123']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    }

    public function test_sin_login_va_al_login(): void
    {
        $this->get('/escribir')->assertRedirect('/login');
    }

    public function test_guarda_un_borrador_de_tema_libre(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->post('/escribir', [
            'titulo' => 'Los ascensores de Valparaíso',
            'contenido' => '<p>Hola</p>',
            'accion' => 'guardar',
        ])->assertRedirect();

        $articulo = Articulo::firstOrFail();
        $this->assertSame(Articulo::BORRADOR, $articulo->estado);
        $this->assertNull($articulo->revista_id);
        $this->assertSame($user->columnista->id, $articulo->columnista_id);
        $this->assertSame('los-ascensores-de-valparaiso', $articulo->slug);
        Http::assertNothingSent();

        $this->actingAs($user)->get('/escribir')->assertOk()->assertSee('Los ascensores de Valparaíso')->assertSee('Borrador');
    }

    public function test_limpia_el_html_peligroso(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->post('/escribir', [
            'titulo' => 'Columna',
            'contenido' => '<p onclick="x()">Hola <strong>mundo</strong></p><script>alert(1)</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">a</a>',
        ]);

        $html = Articulo::firstOrFail()->contenido;
        $this->assertStringContainsString('<strong>mundo</strong>', $html);
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_enviar_a_revision_avisa_y_bloquea_la_edicion(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['titulo' => 'Mi columna', 'imagen' => 'columnas/portada.jpg']);

        $this->actingAs($user)->post("/escribir/{$articulo->id}/enviar")->assertRedirect('/escribir');

        $articulo->refresh();
        $this->assertSame(Articulo::ENVIADA, $articulo->estado);
        $this->assertNotNull($articulo->enviada_at);
        Http::assertSent(fn (Request $r) => str_contains($r['text'], 'Mi columna') && str_contains($r['text'], 'Tema libre'));

        $this->actingAs($user)->put("/escribir/{$articulo->id}", ['titulo' => 'Otro'])->assertForbidden();
        $this->actingAs($user)->get("/escribir/{$articulo->id}/editar")->assertRedirect("/escribir/{$articulo->id}");
        $this->actingAs($user)->delete("/escribir/{$articulo->id}")->assertForbidden();
    }

    public function test_no_se_envia_vacia(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->post('/escribir', ['titulo' => 'Vacía', 'contenido' => '<p><br></p>', 'accion' => 'enviar'])
            ->assertSessionHasErrors('contenido');

        $this->assertSame(Articulo::BORRADOR, Articulo::firstOrFail()->estado);
    }

    public function test_no_se_envia_sin_portada(): void
    {
        Storage::fake('public');
        $user = $this->columnistaConCuenta();
        $datos = ['titulo' => 'Sin foto', 'contenido' => '<p>Texto</p>', 'accion' => 'enviar'];

        $this->actingAs($user)->post('/escribir', $datos)->assertSessionHasErrors('imagen');
        $articulo = Articulo::sole();
        $this->actingAs($user)->post("/escribir/{$articulo->id}/enviar")->assertSessionHasErrors('imagen');
        $this->assertSame(Articulo::BORRADOR, $articulo->fresh()->estado);

        $this->actingAs($user)->put("/escribir/{$articulo->id}", $datos + ['imagen' => UploadedFile::fake()->image('portada.jpg')])
            ->assertSessionHasNoErrors();

        $articulo->refresh();
        $this->assertSame(Articulo::ENVIADA, $articulo->estado);
        $this->assertStringStartsWith('columnas/', $articulo->imagen);
        Storage::disk('public')->assertExists($articulo->imagen);
    }

    public function test_la_portada_se_guarda_en_webp_y_reducida(): void
    {
        Storage::fake('public');
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->post('/escribir', ['titulo' => 'Grande', 'imagen' => UploadedFile::fake()->image('foto.jpg', 3000, 2000)])
            ->assertSessionHasNoErrors();

        $ruta = Articulo::sole()->imagen;
        $this->assertStringEndsWith('.webp', $ruta);
        $info = getimagesize(Storage::disk('public')->path($ruta));
        $this->assertSame([1920, 1080, 'image/webp'], [$info[0], $info[1], $info['mime']]);
        $this->assertSame([$ruta], Storage::disk('public')->allFiles());
    }

    public function test_rechaza_una_portada_muy_pesada_o_ilegible(): void
    {
        Storage::fake('public');
        $user = $this->columnistaConCuenta();

        foreach ([UploadedFile::fake()->image('pesada.jpg')->size(20481), UploadedFile::fake()->create('rota.jpg', 10, 'image/jpeg')] as $i => $imagen) {
            $this->actingAs($user)->post('/escribir', ['titulo' => "Portada {$i}", 'imagen' => $imagen])
                ->assertSessionHasErrors('imagen');
        }

        $this->assertSame(0, Articulo::count());
    }

    public function test_cambiar_o_eliminar_la_portada_borra_los_archivos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('columnas/vieja.jpg', 'x');
        Storage::disk('public')->put('columnas/ancha.jpg', 'x');
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['titulo' => 'Con foto', 'estado' => Articulo::DEVUELTA, 'imagen' => 'columnas/vieja.jpg']);
        $articulo->update(['imagen_desktop' => 'columnas/ancha.jpg']);

        $this->actingAs($user)->put("/escribir/{$articulo->id}", ['titulo' => 'Con foto', 'imagen' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('imagen');

        $this->actingAs($user)->put("/escribir/{$articulo->id}", ['titulo' => 'Con foto', 'imagen' => UploadedFile::fake()->image('nueva.jpg')])
            ->assertSessionHasNoErrors();
        $articulo->refresh();
        $this->assertNull($articulo->imagen_desktop);
        Storage::disk('public')->assertMissing(['columnas/vieja.jpg', 'columnas/ancha.jpg']);

        $borrador = $this->columna($user->columnista, ['imagen' => $articulo->imagen]);
        $this->actingAs($user)->delete("/escribir/{$borrador->id}")->assertRedirect('/escribir');
        Storage::disk('public')->assertMissing($borrador->imagen);
    }

    public function test_una_devuelta_se_puede_corregir_y_reenviar(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::DEVUELTA, 'imagen' => 'columnas/portada.jpg']);

        $this->actingAs($user)->put("/escribir/{$articulo->id}", [
            'titulo' => 'Corregida', 'contenido' => '<p>Mejor</p>', 'accion' => 'enviar',
        ])->assertRedirect('/escribir');

        $this->assertSame(Articulo::ENVIADA, $articulo->fresh()->estado);
        Http::assertSent(fn (Request $r) => str_contains($r['text'], 'corregida'));
    }

    public function test_no_ve_ni_toca_columnas_ajenas(): void
    {
        $yo = $this->columnistaConCuenta();
        $otra = $this->columnistaConCuenta();
        $ajena = $this->columna($otra->columnista);

        $this->actingAs($yo)->get("/escribir/{$ajena->id}")->assertForbidden();
        $this->actingAs($yo)->get("/escribir/{$ajena->id}/editar")->assertForbidden();
        $this->actingAs($yo)->put("/escribir/{$ajena->id}", ['titulo' => 'x'])->assertForbidden();
        $this->actingAs($yo)->post("/escribir/{$ajena->id}/enviar")->assertForbidden();
        $this->actingAs($yo)->delete("/escribir/{$ajena->id}")->assertForbidden();
    }

    public function test_solo_escribe_para_revistas_a_las_que_fue_convocado(): void
    {
        $user = $this->columnistaConCuenta();
        $convocada = $this->revista(['publicada' => false, 'cierre_columnas' => now()->addWeek()->toDateString()]);
        $otra = $this->revista(['publicada' => false]);
        $cerrada = $this->revista(['publicada' => false, 'cierre_columnas' => now()->subDay()->toDateString()]);
        $yaPublicada = $this->revista(['publicada' => true]);
        $user->columnista->convocatorias()->attach([$convocada->id, $cerrada->id, $yaPublicada->id]);

        foreach ([$otra, $cerrada, $yaPublicada] as $revista) {
            $this->actingAs($user)->post('/escribir', ['titulo' => 'X ' . $revista->id, 'revista_id' => $revista->id])
                ->assertSessionHasErrors('revista_id');
        }

        $this->actingAs($user)->post('/escribir', ['titulo' => 'Para el número', 'revista_id' => $convocada->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($convocada->id, Articulo::where('titulo', 'Para el número')->value('revista_id'));

        $this->actingAs($user)->get('/escribir')->assertSee($convocada->titulo)->assertDontSee($cerrada->titulo);
    }

    public function test_actualiza_su_perfil(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->put('/escribir/perfil', ['nombre' => 'Ana Pérez', 'bio' => 'Arquitecta'])->assertRedirect('/escribir/perfil');

        $this->assertSame('Ana Pérez', $user->columnista->fresh()->nombre);
        $this->assertSame('Ana Pérez', $user->fresh()->name);
    }

    public function test_las_pantallas_usan_el_diseno_del_panel(): void
    {
        $user = $this->columnistaConCuenta();
        $revista = $this->revista(['publicada' => false, 'cierre_columnas' => now()->addWeek()->toDateString()]);
        $user->columnista->convocatorias()->attach($revista->id);
        $devuelta = $this->columna($user->columnista, ['estado' => Articulo::DEVUELTA, 'contenido' => '<p>Texto de prueba</p>']);
        $devuelta->forceFill(['nota_editor' => 'Falta el final'])->save();

        $this->actingAs($user)->get('/escribir')->assertOk()
            ->assertSee('Escritorio de columnistas')->assertSee('Con comentarios')->assertSee('Falta el final')
            ->assertSee('Escribir para este número')->assertDontSee('Panel del equipo');

        $this->actingAs($user)->get("/escribir/nueva?revista={$revista->id}")->assertOk()
            ->assertSee('<option value="' . $revista->id . '" selected>', false)
            ->assertSee('data-editor', false)
            ->assertSee('data-sesion', false)
            ->assertSee('data-confirmar="¿Enviar la columna a revisión?', false);

        $this->actingAs($user)->get("/escribir/{$devuelta->id}/editar")->assertOk()
            ->assertSee('Falta el final')
            ->assertSee('value="&lt;p&gt;Texto de prueba&lt;/p&gt;"', false);

        $this->actingAs($user)->get("/escribir/{$devuelta->id}")->assertOk()
            ->assertSee('Vista previa')->assertSee('<p>Texto de prueba</p>', false);

        $this->actingAs($user)->get('/escribir/perfil')->assertOk()
            ->assertSee('name="foto"', false)->assertSee('Cambiar correo o contraseña');
    }

    public function test_al_enviar_vacia_el_borrador_queda_y_el_aviso_no_dice_lo_contrario(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->followingRedirects()->post('/escribir', ['titulo' => 'Vacía', 'contenido' => '', 'accion' => 'enviar'])
            ->assertSee('La columna está vacía')->assertDontSee('No se guardó');

        $this->assertSame(1, Articulo::count());
    }

    public function test_elimina_un_borrador(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista);

        $this->actingAs($user)->delete("/escribir/{$articulo->id}")->assertRedirect('/escribir');

        $this->assertNull($articulo->fresh());
    }

    public function test_sube_su_foto_y_rechaza_lo_que_no_es_imagen(): void
    {
        Storage::fake('public');
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->put('/escribir/perfil', ['nombre' => 'Ana', 'foto' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('foto');

        $this->actingAs($user)->put('/escribir/perfil', ['nombre' => 'Ana', 'foto' => UploadedFile::fake()->image('yo.jpg')])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists($user->columnista->fresh()->foto);
    }

    public function test_al_cambiar_su_foto_no_borra_una_que_usa_otra_ficha(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('columnistas/compartida.jpg', 'x');
        $user = $this->columnistaConCuenta();
        $otra = $this->columnistaConCuenta()->columnista;
        $user->columnista->update(['foto' => 'columnistas/compartida.jpg']);
        $otra->update(['foto' => 'columnistas/compartida.jpg']);

        $this->actingAs($user)->put('/escribir/perfil', ['nombre' => 'Ana', 'foto' => UploadedFile::fake()->image('yo.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists('columnistas/compartida.jpg');

        // La suya, que no usa nadie más, sí se borra
        $propia = $user->columnista->fresh()->foto;
        $this->actingAs($user->fresh())->put('/escribir/perfil', ['nombre' => 'Ana', 'foto' => UploadedFile::fake()->image('yo2.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($propia);
    }

    public function test_un_titulo_grande_pegado_no_se_pierde(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->post('/escribir', ['titulo' => 'Pegada', 'contenido' => '<h1>Título</h1><p>Texto</p><h5>Cierre</h5>'])->assertSessionHasNoErrors();

        $this->assertSame('<h2>Título</h2><p>Texto</p><h4>Cierre</h4>', Articulo::sole()->contenido);
    }

    public function test_corregir_una_devuelta_sin_tocar_el_texto_ni_el_titulo_los_deja_igual(): void
    {
        $user = $this->columnistaConCuenta();
        $antiguo = '<p style="text-align:center">Uno</p>' . "\n" . '<p>Dos</p>';
        $articulo = $this->columna($user->columnista, ['titulo' => 'Antigua', 'estado' => Articulo::DEVUELTA, 'contenido' => $antiguo]);
        $articulo->update(['slug' => 'enlace-compartido']);

        $this->actingAs($user)->put("/escribir/{$articulo->id}", ['titulo' => 'Antigua', 'contenido' => str_replace("\n", "\r\n", $antiguo)])->assertSessionHasNoErrors();

        $articulo->refresh();
        $this->assertSame([$antiguo, 'enlace-compartido'], [$articulo->contenido, $articulo->slug]);
    }

    public function test_un_texto_que_no_cabe_en_la_base_se_explica(): void
    {
        $this->actingAs($this->columnistaConCuenta())->post('/escribir', ['titulo' => 'Larga', 'contenido' => '<p>' . str_repeat('a', 60000) . '</p>'])
            ->assertSessionHasErrors('contenido');
    }

    public function test_una_cuenta_sin_ficha_de_columnista_no_entra(): void
    {
        $user = \App\Models\User::factory()->create(['rol' => 'columnista']);

        $this->actingAs($user)->get('/escribir')->assertForbidden();
    }
}
