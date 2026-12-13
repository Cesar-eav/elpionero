<?php

namespace Tests\Feature\Panel;

use App\Models\Denuncia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class DenunciasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_solo_entra_el_admin(): void
    {
        $denuncia = $this->denuncia();
        $this->get('/panel/denuncias')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/denuncias')->assertForbidden();
        $this->post("/panel/denuncias/{$denuncia->id}/aprobar")->assertForbidden();
        $this->post("/panel/denuncias/{$denuncia->id}/rechazar")->assertForbidden();
        $this->delete("/panel/denuncias/{$denuncia->id}")->assertForbidden();

        $this->assertSame('pendiente', $denuncia->fresh()->estado);
    }

    public function test_lista_filtra_y_busca(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/denuncias')->assertOk()->assertSee('Todavía no hay denuncias.');

        $pendiente = $this->denuncia(['titulo' => 'Vereda rota']);
        $this->denuncia(['titulo' => 'Basural', 'estado' => 'aprobada']);

        $this->get('/panel/denuncias')->assertSeeInOrder(['Vereda rota', 'Basural'])->assertSee(route('panel.denuncias.aprobar', $pendiente->id), false);
        $this->get('/panel/denuncias?estado=aprobada')->assertSee('Basural')->assertDontSee('Vereda rota');
        $this->get('/panel/denuncias?q=vereda')->assertSee('Vereda rota')->assertDontSee('Basural');
    }

    public function test_aprueba_por_id_y_queda_publicada(): void
    {
        $this->entrarComoAdmin();
        $denuncia = $this->denuncia();

        $this->from('/panel/denuncias')->post("/panel/denuncias/{$denuncia->id}/aprobar")
            ->assertRedirect('/panel/denuncias')->assertSessionHas('status');

        $denuncia->refresh();
        $this->assertSame('aprobada', $denuncia->estado);
        $this->assertNotNull($denuncia->approved_at);
        $this->get("/denuncias/{$denuncia->slug}")->assertOk();
    }

    public function test_el_id_no_se_confunde_con_el_enlace_de_otra(): void
    {
        $this->entrarComoAdmin();
        $primera = $this->denuncia();
        // Su enlace es el número de la primera
        $otra = $this->denuncia(['titulo' => (string) $primera->id]);

        $this->post("/panel/denuncias/{$primera->id}/aprobar")->assertRedirect();

        $this->assertSame('aprobada', $primera->fresh()->estado);
        $this->assertSame('pendiente', $otra->fresh()->estado);
    }

    public function test_rechaza_y_borra_las_fotos(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('denuncias/a.jpg', 'x');
        Storage::disk('public')->put('denuncias/d.jpg', 'x');
        $denuncia = $this->denuncia(['imagen1' => 'denuncias/a.jpg', 'imagen4' => 'denuncias/d.jpg']);

        $this->post("/panel/denuncias/{$denuncia->id}/rechazar")->assertRedirect();

        $this->assertModelMissing($denuncia);
        Storage::disk('public')->assertMissing(['denuncias/a.jpg', 'denuncias/d.jpg']);
    }

    public function test_una_aprobada_no_se_rechaza_pero_se_puede_borrar(): void
    {
        $this->entrarComoAdmin();
        $denuncia = $this->denuncia(['estado' => 'aprobada']);

        $this->post("/panel/denuncias/{$denuncia->id}/rechazar")->assertRedirect();
        $this->assertModelExists($denuncia);

        $this->delete("/panel/denuncias/{$denuncia->id}")->assertRedirect();
        $this->assertModelMissing($denuncia);
    }

    /** La API antigua (la que usa el panel Vue) recibe el id: el modelo ya lo resolvía, no daba 404 */
    public function test_la_api_antigua_tambien_aprueba_por_id(): void
    {
        $this->entrarComoAdmin();
        $denuncia = $this->denuncia();

        $this->postJson("/api/denuncias/{$denuncia->id}/aprobar")->assertOk();

        $this->assertSame('aprobada', $denuncia->fresh()->estado);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function denuncia(array $datos = []): Denuncia
    {
        return Denuncia::create($datos + [
            'titulo' => 'Microbasural', 'descripcion' => 'Hay basura acumulada hace semanas', 'ubicacion' => 'Cerro Alegre', 'estado' => 'pendiente',
        ]);
    }
}
