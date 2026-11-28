<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\User;
use App\Notifications\ColumnaAprobada;
use App\Notifications\ColumnaDevuelta;
use App\Notifications\ConvocatoriaRevista;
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

        $this->actingAs($this->admin)->getJson('/api/articulos')->assertOk()
            ->assertJsonPath('por_revisar', 1)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.titulo', 'Para revisar');
    }

    public function test_aprobar_avisa_al_columnista(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::ENVIADA]);

        $this->actingAs($this->admin)->postJson("/api/articulos/{$articulo->id}/aprobar")->assertOk();

        $this->assertSame(Articulo::APROBADA, $articulo->fresh()->estado);
        $this->assertNotNull($articulo->fresh()->aprobada_at);
        Notification::assertSentTo($user, ColumnaAprobada::class);
    }

    public function test_devolver_exige_nota_y_avisa(): void
    {
        $user = $this->columnistaConCuenta();
        $articulo = $this->columna($user->columnista, ['estado' => Articulo::ENVIADA]);

        $this->actingAs($this->admin)->postJson("/api/articulos/{$articulo->id}/devolver")->assertStatus(422);
        $this->actingAs($this->admin)->postJson("/api/articulos/{$articulo->id}/devolver", ['nota_editor' => 'Acorta el inicio'])->assertOk();

        $this->assertSame(Articulo::DEVUELTA, $articulo->fresh()->estado);
        $this->assertSame('Acorta el inicio', $articulo->fresh()->nota_editor);
        Notification::assertSentTo($user, ColumnaDevuelta::class);
    }

    public function test_lo_que_crea_el_admin_queda_aprobado_y_puede_ser_tema_libre(): void
    {
        $columnista = Columnista::create(['nombre' => 'Histórico']);

        $this->actingAs($this->admin)->postJson('/api/articulos', [
            'titulo' => 'Columna del equipo',
            'contenido' => '<p>Hola</p><script>x</script>',
            'columnista_id' => $columnista->id,
            'revista_id' => '',
        ])->assertCreated();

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

        $this->actingAs($this->admin)->putJson("/api/revistas/{$revista->id}", [
            'titulo' => $revista->titulo,
            'fecha_publicacion' => now()->toDateString(),
            'publicada' => '0',
            'convocados_enviado' => '1',
            'convocados' => [$conCuenta->columnista->id, $otroConCuenta->columnista->id, $sinCuenta->id],
        ])->assertOk()->assertJsonPath('data.convocados_count', 3);

        Notification::assertSentTo($conCuenta, ConvocatoriaRevista::class);
        Notification::assertNotSentTo($otroConCuenta, ConvocatoriaRevista::class);
    }

    public function test_actualizar_revista_sin_convocados_no_borra_la_lista(): void
    {
        $user = $this->columnistaConCuenta();
        $revista = $this->revista(['publicada' => false]);
        $revista->convocados()->attach($user->columnista->id);

        $this->actingAs($this->admin)->putJson("/api/revistas/{$revista->id}", [
            'titulo' => $revista->titulo,
            'fecha_publicacion' => now()->toDateString(),
        ])->assertOk();

        $this->assertSame(1, $revista->convocados()->count());
    }

    public function test_columnistas_muestran_estado_de_cuenta(): void
    {
        $this->columnistaConCuenta(['nombre' => 'Activa']);
        Columnista::create(['nombre' => 'Sin cuenta']);

        $datos = collect($this->actingAs($this->admin)->getJson('/api/columnistas')->json('data'))->pluck('estado_cuenta', 'nombre');

        $this->assertSame('activo', $datos['Activa']);
        $this->assertSame('sin_cuenta', $datos['Sin cuenta']);
    }
}
