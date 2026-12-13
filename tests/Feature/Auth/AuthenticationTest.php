<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard-vue');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_el_login_esta_en_castellano_y_explica_el_error(): void
    {
        $this->get('/login')->assertSee('Contraseña')->assertSee('Olvidé mi contraseña')->assertSee('noindex')->assertDontSee('Password');

        $user = User::factory()->create();
        $this->from('/login')->followingRedirects()->post('/login', ['email' => $user->email, 'password' => 'otra'])
            ->assertSee('El correo o la contraseña no coinciden')->assertSee($user->email);
        $this->post('/login', [])->assertSessionHasErrors(['email' => 'Escribe tu correo.', 'password' => 'Escribe tu contraseña.']);
    }

    public function test_las_pantallas_de_acceso_no_envian_su_direccion_a_clarity(): void
    {
        $this->app['env'] = 'production';

        $this->get('/nosotros')->assertSee('clarity.ms')->assertSee(route('login'));
        foreach (['/login', '/forgot-password', '/reset-password/abc?email=a@b.cl', '/bienvenida/abc?email=a@b.cl'] as $ruta) {
            $this->get($ruta)->assertOk()->assertSee('noindex')->assertDontSee('clarity.ms');
        }
        foreach (['/reset-password/abc?email=a@b.cl', '/bienvenida/abc?email=a@b.cl'] as $ruta) {
            $this->get($ruta)->assertSee('name="token" value="abc"', false)->assertSee('value="a@b.cl"', false);
        }
    }

    public function test_cambiar_la_contrasena_explica_los_errores(): void
    {
        $datos = ['token' => 'abc', 'email' => User::factory()->create()->email];

        $this->post('/reset-password', $datos + ['password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors(['password' => 'La contraseña debe tener al menos 8 caracteres.']);
        $this->post('/reset-password', $datos + ['password' => 'unaClaveLarga', 'password_confirmation' => 'unaClaveLarga'])
            ->assertSessionHasErrors(['email' => 'Este enlace ya no sirve. Pide uno nuevo.']);
        $this->post('/forgot-password', ['email' => 'nadie@ejemplo.cl'])
            ->assertSessionHasErrors(['email' => 'No encontramos una cuenta con ese correo.']);
    }
}
