<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Models\Tema;
use App\Models\User;
use App\Support\Columnas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Los Cable a Tierra que firma una persona pasan a ser columnas de tema libre */
class PasarCablesAColumnasTest extends TestCase
{
    use RefreshDatabase;

    public function test_pasa_todo_y_redirige_la_direccion_antigua(): void
    {
        Storage::fake('public');
        foreach (['cable-a-tierra/a.jpg', 'cable-a-tierra/b.jpg'] as $foto) {
            Storage::disk('public')->put($foto, 'x');
        }
        $tema = Tema::create(['nombre' => 'Patrimonio', 'slug' => 'patrimonio']);
        $conFicha = Columnista::create(['nombre' => 'Ana Soto', 'bio' => 'Su biografía']);
        $cable = $this->cable('El mercado', [['nombre' => 'Ana Soto', 'oficio' => 'Otra cosa', 'foto' => 'cable-a-tierra/autores/ana.jpg']], [
            'imagen' => 'cable-a-tierra/a.jpg', 'imagen_desktop' => 'cable-a-tierra/b.jpg', 'video_youtube' => 'https://youtu.be/1GA1rMtMlKU', 'tema_id' => $tema->id,
        ]);
        DB::table('comments')->insert(['commentable_type' => CableATierra::class, 'commentable_id' => $cable->id, 'text' => 'Muy bueno', 'approved' => true]);

        $this->artisan('elpionero:cables-a-columnas')->assertSuccessful();

        $columna = Articulo::sole();
        $campos = ['titulo', 'slug', 'resumen', 'contenido', 'imagen', 'imagen_desktop', 'video_youtube', 'tema_id'];
        $this->assertSame($cable->only($campos), $columna->only($campos));
        $this->assertSame([null, Articulo::APROBADA, '2026-06-04'], [$columna->revista_id, $columna->estado, $columna->fecha()->toDateString()]);
        $this->assertEquals([$cable->created_at, $cable->updated_at], [$columna->created_at, $columna->updated_at]);

        // Usa la ficha que ya existía y solo le completa la foto
        $this->assertTrue($columna->columnista->is($conFicha));
        $this->assertSame(['Su biografía', 'cable-a-tierra/autores/ana.jpg'], array_values($conFicha->fresh()->only(['bio', 'foto'])));
        $this->assertSame('Muy bueno', $columna->comments()->sole()->text);
        Storage::disk('public')->assertExists(['cable-a-tierra/a.jpg', 'cable-a-tierra/b.jpg']);
        $this->assertSame(0, CableATierra::count());

        $this->get('/cable-a-tierra/el-mercado')->assertStatus(301)->assertRedirect('/articulo/el-mercado');
        $this->get('/articulo/el-mercado')->assertOk()->assertSee('Resumen de El mercado')->assertSee('embed/1GA1rMtMlKU', false);
        $this->get('/cable-a-tierra/no-existe')->assertNotFound();
    }

    public function test_varias_firmas_quedan_en_la_misma_columna(): void
    {
        $this->cable('Una escuela', [['nombre' => 'Ana Soto', 'oficio' => 'Historia'], ['nombre' => 'Luis Rojas'], ['nombre' => 'Eva Paz']]);

        $this->artisan('elpionero:cables-a-columnas')->assertSuccessful();

        $columna = Articulo::sole();
        $this->assertSame(['Ana Soto', 'Luis Rojas', 'Eva Paz'], array_column($columna->firmas(), 'nombre'));
        $this->assertCount(3, Columnas::porFirma(Columnas::todas()));

        $luis = Columnista::where('nombre', 'Luis Rojas')->sole();
        $this->get("/columnista/{$luis->id}")->assertOk()->assertSee('Una escuela');

        // En el panel: la encuentra por cualquiera de ellas y no deja borrarlas
        $this->actingAs(User::factory()->admin()->create());
        $this->get("/panel/columnas?columnista_id={$luis->id}")->assertSee('Ana Soto, Luis Rojas y Eva Paz');
        $this->get("/panel/columnas/{$columna->id}/edit")->assertOk()->assertSee('También la firman Luis Rojas y Eva Paz.');
        $this->get("/panel/columnistas/{$luis->id}")->assertSee('Una escuela');
        $this->delete("/panel/columnistas/{$luis->id}");
        $this->assertModelExists($luis);
    }

    public function test_lo_no_publicado_queda_por_revisar_y_lo_de_el_pionero_no_se_toca(): void
    {
        $this->cable('Pendiente', [['nombre' => 'César Andrade']], ['publicado' => false]);
        $this->cable('Publicada', [['nombre' => 'César Andrade Valdebenito']]);
        $nota = $this->cable('Nota propia', null);

        $this->artisan('elpionero:cables-a-columnas')->assertSuccessful();

        $this->assertSame(Articulo::ENVIADA, Articulo::where('slug', 'pendiente')->sole()->estado);
        $this->get('/articulo/pendiente')->assertNotFound();
        $this->get('/cable-a-tierra/pendiente')->assertNotFound();
        $this->assertSame(['César Andrade Valdebenito'], Columnista::pluck('nombre')->all()); // es la misma persona
        $this->assertTrue(CableATierra::sole()->is($nota));
    }

    public function test_simular_no_cambia_nada_y_se_salta_lo_repetido(): void
    {
        $this->cable('Uno', [['nombre' => 'Ana Soto']]);
        $this->artisan('elpionero:cables-a-columnas --simular')->expectsOutputToContain('1 por pasar')->assertSuccessful();
        $this->assertSame([1, 0, 0], [CableATierra::count(), Articulo::count(), Columnista::count()]);

        $this->artisan('elpionero:cables-a-columnas')->assertSuccessful();
        $this->cable('Uno', [['nombre' => 'Ana Soto']]);
        $this->artisan('elpionero:cables-a-columnas')->assertFailed();
        $this->assertSame([1, 1, 1], [CableATierra::count(), Articulo::count(), Columnista::count()]);
    }

    private function cable(string $titulo, ?array $autores, array $datos = []): CableATierra
    {
        $cable = new CableATierra($datos + [
            'titulo' => $titulo, 'slug' => str($titulo)->slug(), 'autores' => $autores, 'resumen' => "Resumen de {$titulo}",
            'contenido' => '<p>Texto</p><img src="/storage/x.jpg" alt="">', 'fecha_publicacion' => '2026-06-04', 'publicado' => true, 'tema_id' => null,
        ]);
        $cable->created_at = $cable->updated_at = '2026-06-05 10:00:00';
        $cable->timestamps = false;
        $cable->save();

        return $cable->fresh();
    }
}
