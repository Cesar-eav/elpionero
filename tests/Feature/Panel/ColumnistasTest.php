<?php

namespace Tests\Feature\Panel;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\User;
use App\Notifications\InvitacionColumnista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class ColumnistasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();
    }

    public function test_solo_entra_el_admin(): void
    {
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => 'luis@example.com']);
        $this->get('/panel/columnistas')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/columnistas')->assertForbidden();
        $this->get('/panel/columnistas/create')->assertForbidden();
        $this->get("/panel/columnistas/{$columnista->id}")->assertForbidden();
        $this->post('/panel/columnistas', ['nombre' => 'Otro'])->assertForbidden();
        $this->put("/panel/columnistas/{$columnista->id}", ['nombre' => 'Otro'])->assertForbidden();
        $this->post("/panel/columnistas/{$columnista->id}/invitar")->assertForbidden();
        $this->delete("/panel/columnistas/{$columnista->id}")->assertForbidden();

        $this->assertSame('Luis', $columnista->fresh()->nombre);
        Notification::assertNothingSent();
    }

    public function test_lista_busca_y_muestra_la_cuenta(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/columnistas')->assertOk()->assertSee('Todavía no hay columnistas.');

        $this->columnistaConCuenta(['nombre' => 'Activa Soto']);
        $sinCuenta = Columnista::create(['nombre' => 'Luis Rojas', 'email' => 'luis@example.com']);

        $this->get('/panel/columnistas')->assertOk()->assertSee('Activa Soto')->assertSee('Con cuenta')
            ->assertSee('Sin cuenta')->assertSee('Invitar a escribir')->assertSee(route('panel.columnistas.invitar', $sinCuenta), false);
        $this->get('/panel/columnistas?q=rojas')->assertSee('Luis Rojas')->assertDontSee('Activa Soto');
        $this->get('/panel/columnistas?q=nadie')->assertSee('Ningún columnista calza');
    }

    public function test_la_ficha_muestra_sus_columnas_sin_borradores(): void
    {
        $this->entrarComoAdmin();
        $columnista = Columnista::create(['nombre' => 'Luis', 'bio' => 'Vive en el cerro']);
        $this->columna($columnista, ['titulo' => 'La enviada', 'estado' => Articulo::ENVIADA]);
        $this->columna($columnista, ['titulo' => 'Borrador privado']);

        $this->get("/panel/columnistas/{$columnista->id}")->assertOk()
            ->assertSee('Vive en el cerro')->assertSee('La enviada')->assertDontSee('Borrador privado');
    }

    public function test_crea_con_foto_nueva(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/columnistas/create')->assertOk()->assertSee('data-recorte', false);

        $this->post('/panel/columnistas', [
            'nombre' => 'Ana', 'email' => 'ana@example.com', 'bio' => 'Arquitecta',
            'participa_proximo_numero' => '1', 'foto' => UploadedFile::fake()->image('ana.jpg'),
        ])->assertRedirect('/panel/columnistas')->assertSessionHas('status');

        $columnista = Columnista::sole();
        $this->assertEquals(1, $columnista->participa_proximo_numero);
        $this->assertStringStartsWith('columnistas/', $columnista->foto);
        Storage::disk('public')->assertExists($columnista->foto);
    }

    public function test_valida(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('portadas/otra.jpg', 'x');

        $this->post('/panel/columnistas', [
            'email' => 'no-es-correo',
            'foto' => UploadedFile::fake()->create('grande.jpg', 3000, 'image/jpeg'),
            'foto_existente' => 'portadas/otra.jpg',
        ])->assertSessionHasErrors(['nombre', 'email', 'foto', 'foto_existente']);

        $this->assertSame(0, Columnista::count());
    }

    public function test_elige_una_foto_del_servidor(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('columnistas/mia.jpg', 'x');
        Storage::disk('public')->put('columnistas/imagenes_autores/otra.jpg', 'x');
        $columnista = Columnista::create(['nombre' => 'Ana', 'foto' => 'columnistas/mia.jpg']);

        $this->get("/panel/columnistas/{$columnista->id}/edit")->assertOk()
            ->assertSee('value="columnistas/imagenes_autores/otra.jpg"', false);

        $this->put("/panel/columnistas/{$columnista->id}", ['nombre' => 'Ana', 'foto_existente' => 'columnistas/imagenes_autores/otra.jpg'])
            ->assertRedirect('/panel/columnistas');

        $this->assertSame('columnistas/imagenes_autores/otra.jpg', $columnista->fresh()->foto);
        Storage::disk('public')->assertExists('columnistas/mia.jpg');
    }

    public function test_al_subir_otra_foto_borra_la_anterior_solo_si_nadie_mas_la_usa(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('columnistas/compartida.jpg', 'x');
        $ana = Columnista::create(['nombre' => 'Ana', 'foto' => 'columnistas/compartida.jpg']);
        $luis = Columnista::create(['nombre' => 'Luis', 'foto' => 'columnistas/compartida.jpg']);

        // La foto elegida no le gana al archivo nuevo (así llega un recorte)
        $this->put("/panel/columnistas/{$ana->id}", ['nombre' => 'Ana', 'foto_existente' => 'columnistas/compartida.jpg', 'foto' => UploadedFile::fake()->image('a.jpg')])
            ->assertRedirect();
        $this->assertNotSame('columnistas/compartida.jpg', $ana->fresh()->foto);
        Storage::disk('public')->assertExists('columnistas/compartida.jpg');

        $this->put("/panel/columnistas/{$luis->id}", ['nombre' => 'Luis', 'foto' => UploadedFile::fake()->image('l.jpg')])->assertRedirect();
        Storage::disk('public')->assertMissing('columnistas/compartida.jpg');
    }

    public function test_guardar_sin_elegir_foto_la_mantiene(): void
    {
        $this->entrarComoAdmin();
        $columnista = Columnista::create(['nombre' => 'Ana', 'foto' => 'imagenes_autores/antigua.jpg']);

        $this->put("/panel/columnistas/{$columnista->id}", ['nombre' => 'Ana María'])->assertRedirect();

        $this->assertSame(['Ana María', 'imagenes_autores/antigua.jpg'], [$columnista->fresh()->nombre, $columnista->fresh()->foto]);
    }

    public function test_invita_y_reenvia_sin_duplicar_la_cuenta(): void
    {
        $this->entrarComoAdmin();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => 'luis@example.com']);

        $this->from('/panel/columnistas')->post("/panel/columnistas/{$columnista->id}/invitar")
            ->assertRedirect('/panel/columnistas')->assertSessionHas('status', 'Invitación enviada a luis@example.com.');
        $this->get('/panel/columnistas')->assertSee('Reenviar invitación');
        $this->post("/panel/columnistas/{$columnista->id}/invitar")->assertRedirect();

        $this->assertSame(1, User::where('email', 'luis@example.com')->count());
        Notification::assertSentToTimes($columnista->fresh()->user, InvitacionColumnista::class, 2);
    }

    public function test_no_invita_con_el_correo_de_un_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => $admin->email]);

        $this->actingAs($admin)->from('/panel/columnistas')->post("/panel/columnistas/{$columnista->id}/invitar")
            ->assertRedirect('/panel/columnistas')->assertSessionHasErrors('email');

        $this->assertSame('admin', $admin->fresh()->rol);
        Notification::assertNothingSent();
    }

    public function test_si_el_correo_falla_se_avisa_sin_error(): void
    {
        $this->entrarComoAdmin();
        $columnista = Columnista::create(['nombre' => 'Luis', 'email' => 'luis@example.com']);
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP caído'));

        $this->from('/panel/columnistas')->followingRedirects()->post("/panel/columnistas/{$columnista->id}/invitar")->assertOk()->assertSee('no salió');
    }

    public function test_borra_con_su_foto(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('public')->put('columnistas/foto.jpg', 'x');
        $columnista = Columnista::create(['nombre' => 'Ana', 'foto' => 'columnistas/foto.jpg']);

        $this->delete("/panel/columnistas/{$columnista->id}")->assertRedirect('/panel/columnistas');

        $this->assertModelMissing($columnista);
        Storage::disk('public')->assertMissing('columnistas/foto.jpg');
    }

    public function test_no_borra_a_quien_tiene_columnas(): void
    {
        $this->entrarComoAdmin();
        $columnista = Columnista::create(['nombre' => 'Ana']);
        $columna = $this->columna($columnista);

        $this->delete("/panel/columnistas/{$columnista->id}")->assertRedirect("/panel/columnistas/{$columnista->id}");

        $this->assertModelExists($columnista);
        $this->assertModelExists($columna);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }
}
