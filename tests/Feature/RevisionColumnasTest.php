<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\User;
use App\Notifications\ColumnaAprobada;
use App\Notifications\ColumnaDevuelta;
use App\Notifications\ConvocatoriaRevista;
use App\Support\Columnistas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RevisionColumnasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_el_panel_no_muestra_borradores_y_cuenta_las_por_revisar(): void
    {
        $columnista = $this->columnistaConCuenta()->columnista;
        $this->columna($columnista, ['titulo' => 'Borrador privado']);
        $this->columna($columnista, ['titulo' => 'Para revisar', 'estado' => Articulo::ENVIADA]);

        $respuesta = $this->actingAs($this->admin)->get('/panel/columnas')->assertOk()
            ->assertSee('Para revisar')->assertDontSee('Borrador privado')
            ->assertSee('Hay una columna esperando revisión');

        $this->assertSame(1, $respuesta->viewData('porRevisar'));
        $this->assertSame(1, $respuesta->viewData('columnas')->total());
    }

    public function test_aprobar_avisa_al_columnista(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::ENVIADA]);

        $this->actingAs($this->admin)->post("/panel/columnas/{$articulo->id}/aprobar")
            ->assertRedirect('/panel/columnas')->assertSessionHas('status');

        $this->assertSame(Articulo::APROBADA, $articulo->fresh()->estado);
        $this->assertNotNull($articulo->fresh()->aprobada_at);
        Notification::assertSentTo($user, ColumnaAprobada::class);
    }

    public function test_si_el_correo_falla_la_decision_queda_y_se_avisa_al_equipo(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::ENVIADA]);
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP caído'));

        $this->actingAs($this->admin)->followingRedirects()->post("/panel/columnas/{$articulo->id}/aprobar")
            ->assertOk()->assertSee('el correo no salió')->assertSee($user->email);

        $this->assertSame(Articulo::APROBADA, $articulo->fresh()->estado);
    }

    public function test_devolver_exige_nota_y_avisa(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::ENVIADA]);
        $revision = "/panel/columnas/{$articulo->id}";

        $this->actingAs($this->admin)->from($revision)->post("{$revision}/devolver")
            ->assertRedirect($revision)->assertSessionHasErrors(['nota_editor' => 'Escribe qué debe revisar.']);
        $this->assertSame(Articulo::ENVIADA, $articulo->fresh()->estado);
        Notification::assertNothingSent();

        $this->actingAs($this->admin)->post("{$revision}/devolver", ['nota_editor' => 'Acorta el inicio'])->assertRedirect('/panel/columnas');

        $this->assertSame(Articulo::DEVUELTA, $articulo->fresh()->estado);
        $this->assertSame('Acorta el inicio', $articulo->fresh()->nota_editor);
        Notification::assertSentTo($user, ColumnaDevuelta::class);
    }

    public function test_la_pantalla_de_revision_ofrece_lo_que_corresponde_al_estado(): void
    {
        $columnista = $this->columnistaConCuenta()->columnista;
        $enviada = $this->columna($columnista, ['estado' => Articulo::ENVIADA, 'contenido' => '<p>El texto a revisar</p>']);
        $devuelta = $this->columna($columnista, ['estado' => Articulo::DEVUELTA]);
        $devuelta->forceFill(['nota_editor' => 'Falta una fuente'])->save();
        $aprobada = $this->columna($columnista, ['estado' => Articulo::APROBADA]);
        $borrador = $this->columna($columnista);
        $this->actingAs($this->admin);

        $aprobar = fn (Articulo $a) => route('panel.columnas.aprobar', $a);
        $devolver = fn (Articulo $a) => route('panel.columnas.devolver', $a);

        $this->get("/panel/columnas/{$enviada->id}")->assertOk()
            ->assertSee('<p>El texto a revisar</p>', false)->assertSee('name="nota_editor"', false)
            ->assertSee($aprobar($enviada), false)->assertSee($devolver($enviada), false);
        // La nota anterior se muestra, pero no queda escrita para que no se reenvíe sin querer
        $this->get("/panel/columnas/{$devuelta->id}")->assertSee('Falta una fuente')->assertSee('></textarea>', false)
            ->assertSee($aprobar($devuelta), false)->assertDontSee($devolver($devuelta), false);
        $this->get("/panel/columnas/{$aprobada->id}")->assertDontSee($aprobar($aprobada), false)->assertSee($devolver($aprobada), false);
        $this->get("/panel/columnas/{$borrador->id}")->assertSee('todavía no lo envía')->assertDontSee('name="nota_editor"', false);
    }

    public function test_no_decide_sobre_un_estado_que_no_corresponde(): void
    {
        $user = $this->columnistaConCuenta();
        $borrador = $this->columna($user->columnista);
        $aprobada = $this->columna($user->columnista, ['estado' => Articulo::APROBADA]);
        $this->actingAs($this->admin);

        $this->post("/panel/columnas/{$borrador->id}/aprobar")->assertRedirect("/panel/columnas/{$borrador->id}");
        $this->post("/panel/columnas/{$borrador->id}/devolver", ['nota_editor' => 'x'])->assertRedirect();
        $this->post("/panel/columnas/{$aprobada->id}/aprobar")->assertRedirect(); // doble envío: no repite el correo

        $this->assertSame(Articulo::BORRADOR, $borrador->fresh()->estado);
        Notification::assertNothingSent();
    }

    public function test_lo_que_crea_el_admin_queda_aprobado_y_puede_ser_tema_libre(): void
    {
        $columnista = Columnista::create(['nombre' => 'Histórico']);

        $this->actingAs($this->admin)->post('/panel/columnas', [
            'titulo' => 'Columna del equipo',
            'contenido' => '<p>Hola</p><script>x</script>',
            'columnista_id' => $columnista->id,
            'revista_id' => '',
        ])->assertRedirect('/panel/columnas')->assertSessionHasNoErrors();

        $articulo = Articulo::firstOrFail();
        $this->assertSame(Articulo::APROBADA, $articulo->estado);
        $this->assertNull($articulo->revista_id);
        $this->assertStringNotContainsString('script', $articulo->contenido);
    }

    public function test_convocar_avisa_solo_a_los_nuevos_con_cuenta(): void
    {
        $conCuenta = $this->columnistaConCuenta();
        $otroConCuenta = $this->columnistaConCuenta();
        $sinCuenta = Columnista::create(['nombre' => 'Sin cuenta']);
        $revista = $this->revista(['publicada' => false]);
        $revista->convocados()->attach($otroConCuenta->columnista->id);

        $this->actingAs($this->admin)->put("/panel/revistas/{$revista->id}", [
            'titulo' => $revista->titulo,
            'fecha_publicacion' => now()->toDateString(),
            'publicada' => '0',
            'convocados_enviado' => '1',
            'convocados' => [$conCuenta->columnista->id, $otroConCuenta->columnista->id, $sinCuenta->id],
        ])->assertRedirect('/panel/revistas')->assertSessionHasNoErrors();

        $this->assertSame(3, $revista->convocados()->count());
        Notification::assertSentTo($conCuenta, ConvocatoriaRevista::class);
        Notification::assertNotSentTo($otroConCuenta, ConvocatoriaRevista::class);
    }

    public function test_actualizar_revista_sin_convocados_no_borra_la_lista(): void
    {
        $user = $this->columnistaConCuenta();
        $revista = $this->revista(['publicada' => false]);
        $revista->convocados()->attach($user->columnista->id);

        $this->actingAs($this->admin)->put("/panel/revistas/{$revista->id}", [
            'titulo' => $revista->titulo,
            'fecha_publicacion' => now()->toDateString(),
        ])->assertRedirect('/panel/revistas')->assertSessionHasNoErrors();

        $this->assertSame(1, $revista->convocados()->count());
    }

    public function test_columnistas_muestran_estado_de_cuenta(): void
    {
        $this->columnistaConCuenta(['nombre' => 'Activa']);
        Columnista::create(['nombre' => 'Sin cuenta']);

        $columnistas = $this->actingAs($this->admin)->get('/panel/columnistas')->assertOk()->viewData('columnistas');
        $datos = $columnistas->getCollection()->mapWithKeys(fn (Columnista $c) => [$c->nombre => Columnistas::estadoCuenta($c)]);

        $this->assertSame('activo', $datos['Activa']);
        $this->assertSame('sin_cuenta', $datos['Sin cuenta']);
    }
}
