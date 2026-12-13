<?php

namespace Tests\Feature;

use App\Models\Columnista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CrearCuentaColumnistaTest extends TestCase
{
    use RefreshDatabase;

    public function test_con_la_clave_que_muestra_se_entra_a_escribir(): void
    {
        $this->assertSame(0, Artisan::call('columnista:cuenta', ['correo' => 'Ana@Example.com', 'nombre' => 'Ana Pérez']));
        $this->assertSame(1, preg_match('/Contraseña: (\S+)/u', Artisan::output(), $m));

        $this->post('/login', ['email' => 'ana@example.com', 'password' => $m[1]])->assertRedirect('/escribir');
        $this->get('/escribir')->assertOk()->assertSee('Hola, Ana')->assertSee('Nueva columna');
        $this->get('/panel')->assertForbidden();
    }

    public function test_no_toca_cuentas_ni_fichas_que_ya_existen(): void
    {
        User::factory()->admin()->create(['email' => 'equipo@example.com']);
        Columnista::create(['nombre' => 'Luis Rojas', 'email' => 'luis@example.com']);

        foreach (['equipo@example.com', 'luis@example.com', 'no-es-correo'] as $correo) {
            $this->artisan('columnista:cuenta', ['correo' => $correo, 'nombre' => 'Otro'])->assertFailed();
        }

        $this->assertSame([1, 1], [User::count(), Columnista::count()]);
    }
}
