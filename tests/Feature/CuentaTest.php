<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** /profile, /confirm-password y /verify-email: el diseño de la revista y en castellano */
class CuentaTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_la_cuenta_se_ve_dentro_del_panel_de_cada_rol(): void
    {
        $this->actingAs($this->columnistaConCuenta())->get('/profile')->assertOk()
            ->assertSee('Mi cuenta')->assertSee('Escritorio de columnistas')->assertSee('Cambiar contraseña')
            ->assertSee('noindex')->assertDontSee('Delete Account');

        $this->actingAs(User::factory()->admin()->create())->get('/profile')->assertOk()->assertSee('Panel del equipo');
    }

    public function test_guardar_avisa_en_castellano(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->patch('/profile', ['name' => 'Ana', 'email' => $user->email])
            ->assertSee('Datos guardados.');

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->put('/password', ['current_password' => 'password', 'password' => 'otra-clave-larga', 'password_confirmation' => 'otra-clave-larga'])
            ->assertSee('Contraseña cambiada.');
    }

    public function test_los_errores_de_contrasena_y_de_borrado_se_ven_en_castellano(): void
    {
        $user = $this->columnistaConCuenta();

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->put('/password', ['current_password' => 'mala', 'password' => 'corta', 'password_confirmation' => 'otra'])
            ->assertSee('La contraseña no es correcta.')
            ->assertSee('El campo contraseña debe tener al menos 8 caracteres.')
            ->assertSee('La confirmación de contraseña no coincide.')
            ->assertSee('id="current_password-error"', false);

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->delete('/profile', ['password' => 'mala'])
            ->assertSee('id="password-borrar-error"', false)
            ->assertSee('<details  open', false);

        $this->assertNotNull($user->fresh());
    }

    public function test_confirmar_la_contrasena_esta_en_castellano(): void
    {
        $this->actingAs($this->columnistaConCuenta())->get('/confirm-password')->assertOk()
            ->assertSee('Confirma tu contraseña')->assertSee('noindex')->assertDontSee('secure area');
    }

    public function test_verificar_el_correo_esta_en_castellano_y_permite_salir(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email')->assertOk()
            ->assertSee('Verifica tu correo')->assertSee('Enviar otro enlace')
            ->assertSee('action="' . route('logout') . '"', false)
            ->assertDontSee('Thanks for signing up');
    }
}
