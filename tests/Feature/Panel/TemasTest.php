<?php

namespace Tests\Feature\Panel;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\CreaColumnas;
use Tests\TestCase;

class TemasTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    public function test_solo_entra_el_admin(): void
    {
        $tema = $this->tema('Ascensores');
        $this->get('/panel/temas')->assertRedirect('/login');

        $this->actingAs($this->columnistaConCuenta());
        $this->get('/panel/temas')->assertForbidden();
        $this->post('/panel/temas', ['nombre' => 'Otro'])->assertForbidden();
        $this->put("/panel/temas/{$tema->id}", ['nombre' => 'Otro'])->assertForbidden();
        $this->post("/panel/temas/{$tema->id}/mover", ['direccion' => 'subir'])->assertForbidden();
        $this->delete("/panel/temas/{$tema->id}")->assertForbidden();

        $this->assertSame(['Ascensores'], Tema::pluck('nombre')->all());
    }

    public function test_lista_con_sus_totales(): void
    {
        $this->entrarComoAdmin();
        $this->get('/panel/temas')->assertOk()->assertSee('Todavía no hay temas.');

        $tema = $this->tema('Ascensores');
        $columnista = Columnista::create(['nombre' => 'Juana']);
        $revista = $this->revista(['tema_id' => $tema->id]);
        $this->columna($columnista, ['estado' => Articulo::APROBADA, 'revista_id' => $revista->id]);
        $this->columna($columnista, ['revista_id' => $revista->id]); // borrador

        $this->get('/panel/temas')->assertSee('Ascensores')->assertSee('1 columna · 1 revista')->assertSee($tema->enlace(), false);
        $this->get('/panel')->assertSee(route('panel.temas.index'), false);
    }

    public function test_crea_y_valida(): void
    {
        $this->entrarComoAdmin();

        $this->post('/panel/temas', ['nombre' => 'Espacio público', 'descripcion' => 'Plazas'])
            ->assertRedirect('/panel/temas')->assertSessionHas('status');
        $tema = Tema::sole();
        $this->assertSame(['espacio-publico', 'Plazas', 1], [$tema->slug, $tema->descripcion, (int) $tema->orden]);

        $this->post('/panel/temas', ['nombre' => 'Espacio público'])->assertSessionHasErrors(['nombre' => 'Ya existe un tema con ese nombre.']);
        $this->from('/panel/temas')->followingRedirects()->post('/panel/temas', ['descripcion' => 'Lo escrito'])
            ->assertSee('Falta completar nombre.')->assertSee('value="Lo escrito"', false);
        $this->assertSame(1, Tema::count());
    }

    public function test_edita_sin_cambiar_el_enlace(): void
    {
        $this->entrarComoAdmin();
        $tema = $this->tema('Transporte');

        $this->get("/panel/temas?editar={$tema->id}")->assertOk()->assertSee('Editar tema')->assertSee('value="Transporte"', false);

        $this->put("/panel/temas/{$tema->id}", ['nombre' => 'Micros y trole'])->assertRedirect('/panel/temas')->assertSessionHasNoErrors();

        $this->assertSame(['Micros y trole', 'transporte'], [$tema->refresh()->nombre, $tema->slug]);
    }

    public function test_sube_y_baja(): void
    {
        $this->entrarComoAdmin();
        [$a, $b, $c] = [$this->tema('A', 1), $this->tema('B', 2), $this->tema('C', 3)];
        $orden = fn () => Tema::orderBy('orden')->pluck('nombre')->all();
        $mover = fn (Tema $t, string $direccion) => $this->post("/panel/temas/{$t->id}/mover", ['direccion' => $direccion])->assertRedirect();

        $mover($c, 'subir');
        $this->assertSame(['A', 'C', 'B'], $orden());
        $mover($a, 'bajar');
        $this->assertSame(['C', 'A', 'B'], $orden());

        // En los extremos no pasa nada
        $mover($c, 'subir');
        $mover($b, 'bajar');
        $this->assertSame(['C', 'A', 'B'], $orden());

        $this->post("/panel/temas/{$a->id}/mover", ['direccion' => 'lado'])->assertSessionHasErrors('direccion');
    }

    public function test_borrar_deja_la_revista_sin_tema(): void
    {
        $this->entrarComoAdmin();
        $tema = $this->tema('Ascensores');
        $revista = $this->revista(['tema_id' => $tema->id]);

        $this->delete("/panel/temas/{$tema->id}")->assertRedirect('/panel/temas')->assertSessionHas('status');

        $this->assertModelMissing($tema);
        $this->assertNull($revista->fresh()->tema_id);
    }

    private function entrarComoAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function tema(string $nombre, int $orden = 1): Tema
    {
        return Tema::create(['nombre' => $nombre, 'slug' => \Illuminate\Support\Str::slug($nombre), 'orden' => $orden]);
    }
}
