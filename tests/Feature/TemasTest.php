<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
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
        $this->getJson('/api/temas')->assertUnauthorized();
        $this->postJson('/api/temas', ['nombre' => 'Ascensores'])->assertUnauthorized();
        $this->actingAs($this->columnistaConCuenta())->getJson('/api/temas')->assertForbidden();
    }

    public function test_crear_renombrar_ordenar_y_eliminar(): void
    {
        $this->actingAs($this->admin);

        $a = $this->postJson('/api/temas', ['nombre' => 'Espacio público'])->assertCreated()->json('data');
        $b = $this->postJson('/api/temas', ['nombre' => 'Transporte'])->assertCreated()->json('data');
        $this->assertSame('espacio-publico', $a['slug']);
        $this->postJson('/api/temas', ['nombre' => 'Transporte'])->assertJsonValidationErrorFor('nombre');

        // Renombrar no cambia el enlace
        $this->putJson("/api/temas/{$a['id']}", ['nombre' => 'Plazas y muros'])->assertOk();
        $this->assertSame('espacio-publico', Tema::find($a['id'])->slug);

        $this->postJson('/api/temas/ordenar', ['ids' => [$b['id'], $a['id']]])->assertOk();
        $this->assertSame(['Transporte', 'Plazas y muros'], collect($this->getJson('/api/temas')->json())->pluck('nombre')->all());

        $revista = $this->revista(['tema_id' => $a['id']]);
        $this->deleteJson("/api/temas/{$a['id']}")->assertOk();
        $this->assertNull($revista->fresh()->tema_id);
    }

    public function test_el_total_cuenta_las_columnas_que_heredan_el_tema(): void
    {
        $tema = Tema::create(['nombre' => 'Ascensores', 'slug' => 'ascensores']);
        $columnista = Columnista::create(['nombre' => 'Juana', 'email' => 'j@ejemplo.cl']);
        $revista = $this->revista(['tema_id' => $tema->id]);
        $this->columna($columnista, ['estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);
        $this->columna($columnista, ['revista_id' => $revista->id]); // borrador

        $this->actingAs($this->admin)->getJson('/api/temas')->assertJsonPath('0.columnas', 1)->assertJsonPath('0.revistas_count', 1);
    }

    public function test_la_revista_guarda_numero_edicion_tema_y_pdf(): void
    {
        $this->actingAs($this->admin);
        $tema = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);
        Storage::disk('public')->put('Ediciones/EPDV_MAYO.pdf', 'pdf');
        $datos = ['titulo' => 'Número diez', 'numero' => 10, 'edicion' => 'Enero 2027', 'tema_id' => $tema->id, 'fecha_publicacion' => '2027-01-31'];

        $revista = $this->post('/api/revistas', $datos + ['pdf' => 'EPDV_MAYO.pdf'])->assertCreated()->json('data');
        $this->assertDatabaseHas('revistas', ['id' => $revista['id'], 'numero' => 10, 'edicion' => 'Enero 2027', 'tema_id' => $tema->id, 'pdf' => 'EPDV_MAYO.pdf']);

        // Subir uno con el mismo nombre no pisa el anterior
        $this->post("/api/revistas/{$revista['id']}", $datos + ['_method' => 'PUT', 'pdf_archivo' => UploadedFile::fake()->create('Enero 2027.pdf', 100, 'application/pdf')])
            ->assertOk()->assertJsonPath('data.pdf', 'enero_2027.pdf');
        Storage::disk('public')->assertExists(['Ediciones/EPDV_MAYO.pdf', 'Ediciones/enero_2027.pdf']);

        $this->getJson('/api/revistas/pdfs')->assertOk()->assertJsonPath('archivos', ['EPDV_MAYO.pdf', 'enero_2027.pdf']);

        $this->postJson('/api/revistas', ['titulo' => 'Repetida', 'numero' => 10, 'fecha_publicacion' => '2027-01-31'])->assertJsonValidationErrorFor('numero');
        $this->postJson('/api/revistas', ['titulo' => 'Otra', 'fecha_publicacion' => '2027-01-31', 'pdf' => '../../.env'])->assertJsonValidationErrorFor('pdf');
    }

    public function test_guardar_sin_cambiar_el_titulo_mantiene_el_enlace(): void
    {
        $this->actingAs($this->admin);
        $revista = $this->revista(['titulo' => 'Corregida', 'slug' => 'enlace-viejo']);
        $columnista = Columnista::create(['nombre' => 'Juana', 'email' => 'j@ejemplo.cl']);
        $columna = $this->columna($columnista, ['titulo' => 'También corregida']);
        $columna->update(['slug' => 'columna-vieja']);
        $tema = Tema::create(['nombre' => 'Transporte', 'slug' => 'transporte']);

        $this->putJson("/api/revistas/{$revista->id}", ['titulo' => 'Corregida', 'fecha_publicacion' => '2026-01-01'])->assertOk();
        $this->putJson("/api/articulos/{$columna->id}", ['titulo' => 'También corregida', 'contenido' => '<p>x</p>', 'columnista_id' => $columnista->id, 'tema_id' => $tema->id])->assertOk();

        $this->assertSame('enlace-viejo', $revista->fresh()->slug);
        $this->assertSame('columna-vieja', $columna->fresh()->slug);
        $this->assertSame($tema->id, $columna->fresh()->tema_id);
    }

    public function test_cable_a_tierra_guarda_su_tema(): void
    {
        $tema = Tema::create(['nombre' => 'Patrimonio', 'slug' => 'patrimonio']);

        $this->actingAs($this->admin)->postJson('/api/cable-a-tierra', [
            'titulo' => 'Cable', 'resumen' => 'r', 'contenido' => '<p>c</p>', 'fecha_publicacion' => '2026-10-01', 'tema_id' => $tema->id,
        ])->assertCreated();

        $this->assertSame($tema->id, CableATierra::first()->tema_id);
    }
}
