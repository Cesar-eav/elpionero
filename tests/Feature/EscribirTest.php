<?php

namespace Tests\Feature;

use App\Models\Articulo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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
        $articulo = $this->columna($user->columnista, ['titulo' => 'Mi columna']);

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

    public function test_una_devuelta_se_puede_corregir_y_reenviar(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::DEVUELTA]);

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

    public function test_una_cuenta_sin_ficha_de_columnista_no_entra(): void
    {
        $user = \App\Models\User::factory()->create(['rol' => 'columnista']);

        $this->actingAs($user)->get('/escribir')->assertForbidden();
    }
}
