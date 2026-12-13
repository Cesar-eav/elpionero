<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Models\Revista;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Panel: temas, y número, edición y PDF de cada revista */
class TemasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_los_temas_son_solo_del_admin(): void
    {
        $this->get('/panel/temas')->assertRedirect('/login');
        $this->post('/panel/temas', ['nombre' => 'Ascensores'])->assertRedirect('/login');
        $this->actingAs($this->columnistaConCuenta())->get('/panel/temas')->assertForbidden();
        $this->assertSame(0, Tema::count());
    }

    public function test_crear_renombrar_ordenar_y_eliminar(): void
    {
        $this->actingAs($this->admin);

        $this->post('/panel/temas', ['nombre' => 'Espacio público'])->assertSessionHasNoErrors();
        $this->post('/panel/temas', ['nombre' => 'Transporte'])->assertSessionHasNoErrors();
        $a = Tema::where('nombre', 'Espacio público')->firstOrFail();
        $b = Tema::where('nombre', 'Transporte')->firstOrFail();
        $this->assertSame('espacio-publico', $a->slug);
        $this->post('/panel/temas', ['nombre' => 'Transporte'])->assertSessionHasErrors('nombre');

        // Renombrar no cambia el enlace
        $this->put("/panel/temas/{$a->id}", ['nombre' => 'Plazas y muros'])->assertSessionHasNoErrors();
        $this->assertSame('espacio-publico', $a->fresh()->slug);

        $this->post("/panel/temas/{$b->id}/mover", ['direccion' => 'subir'])->assertRedirect();
        $this->assertSame(['Transporte', 'Plazas y muros'], Tema::orderBy('orden')->pluck('nombre')->all());

        $revista = $this->revista(['tema_id' => $a->id]);
        $this->delete("/panel/temas/{$a->id}")->assertRedirect('/panel/temas');
        $this->assertNull($revista->fresh()->tema_id);
    }

    public function test_el_total_cuenta_las_columnas_que_heredan_el_tema(): void
    {
        $tema = Tema::create(['nombre' => 'Ascensores', 'slug' => 'ascensores']);
        $columnista = Columnista::create(['nombre' => 'Juana', 'email' => 'j@ejemplo.cl']);
        $revista = $this->revista(['tema_id' => $tema->id]);
        $this->columna($columnista, ['estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);
        $this->columna($columnista, ['revista_id' => $revista->id]); // borrador

        $respuesta = $this->actingAs($this->admin)->get('/panel/temas')->assertOk();

        $this->assertSame(1, $respuesta->viewData('columnas')[$tema->id]);
        $this->assertSame(1, $respuesta->viewData('temas')->first()->revistas_count);
    }

    public function test_la_revista_guarda_numero_edicion_tema_y_pdf(): void
    {
        $this->actingAs($this->admin);
        $tema = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);
        Storage::disk('public')->put('Ediciones/EPDV_MAYO.pdf', 'pdf');
        $datos = ['titulo' => 'Número diez', 'numero' => 10, 'edicion' => 'Enero 2027', 'tema_id' => $tema->id, 'fecha_publicacion' => '2027-01-31'];

        $this->post('/panel/revistas', $datos + ['pdf' => 'EPDV_MAYO.pdf'])->assertSessionHasNoErrors();
        $revista = Revista::where('titulo', 'Número diez')->firstOrFail();
        $this->assertDatabaseHas('revistas', ['id' => $revista->id, 'numero' => 10, 'edicion' => 'Enero 2027', 'tema_id' => $tema->id, 'pdf' => 'EPDV_MAYO.pdf']);

        // Subir uno con el mismo nombre no pisa el anterior
        $this->put("/panel/revistas/{$revista->id}", $datos + ['pdf_archivo' => UploadedFile::fake()->create('Enero 2027.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->assertSame('enero_2027.pdf', $revista->fresh()->pdf);
        Storage::disk('public')->assertExists(['Ediciones/EPDV_MAYO.pdf', 'Ediciones/enero_2027.pdf']);

        // Los dos se ofrecen para elegir
        $pdfs = $this->get("/panel/revistas/{$revista->id}/edit")->assertOk()->viewData('pdfs');
        $this->assertSame(['EPDV_MAYO.pdf', 'enero_2027.pdf'], array_keys($pdfs));

        $this->post('/panel/revistas', ['titulo' => 'Repetida', 'numero' => 10, 'fecha_publicacion' => '2027-01-31'])->assertSessionHasErrors('numero');
        $this->post('/panel/revistas', ['titulo' => 'Otra', 'fecha_publicacion' => '2027-01-31', 'pdf' => '../../.env'])->assertSessionHasErrors('pdf');
    }

    public function test_guardar_sin_cambiar_el_titulo_mantiene_el_enlace(): void
    {
        $this->actingAs($this->admin);
        $revista = $this->revista(['titulo' => 'Corregida', 'slug' => 'enlace-viejo']);
        $columnista = Columnista::create(['nombre' => 'Juana', 'email' => 'j@ejemplo.cl']);
        $columna = $this->columna($columnista, ['titulo' => 'También corregida']);
        $columna->update(['slug' => 'columna-vieja']);
        $tema = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);

        $this->put("/panel/revistas/{$revista->id}", ['titulo' => 'Corregida', 'fecha_publicacion' => '2026-01-01'])->assertSessionHasNoErrors();
        $this->put("/panel/columnas/{$columna->id}", ['titulo' => 'También corregida', 'contenido' => '<p>x</p>', 'columnista_id' => $columnista->id, 'tema_id' => $tema->id])->assertSessionHasNoErrors();

        $this->assertSame('enlace-viejo', $revista->fresh()->slug);
        $this->assertSame('columna-vieja', $columna->fresh()->slug);
        $this->assertSame($tema->id, $columna->fresh()->tema_id);
    }

    public function test_cable_a_tierra_guarda_su_tema(): void
    {
        $tema = Tema::create(['nombre' => 'Patrimonio', 'slug' => 'patrimonio']);

        $this->actingAs($this->admin)->post('/panel/cable-a-tierra', [
            'titulo' => 'Cable', 'resumen' => 'r', 'contenido' => '<p>c</p>', 'fecha_publicacion' => '2026-10-01', 'tema_id' => $tema->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($tema->id, CableATierra::first()->tema_id);
    }
}
