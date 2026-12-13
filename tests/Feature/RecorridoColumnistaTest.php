<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\Articulo;
use App\Models\SolicitudColumnista;
use App\Models\User;
use App\Notifications\ColumnaAprobada;
use App\Notifications\ColumnaDevuelta;
use App\Notifications\InvitacionColumnista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** De «Quiero escribir» a la columna publicada, pasando por todas las pantallas */
class RecorridoColumnistaTest extends TestCase
{
    use RefreshDatabase;

    public function test_de_la_solicitud_a_la_columna_publicada(): void
    {
        Storage::fake('public');
        Notification::fake();
        config(['services.telegram.token' => 'TOKEN', 'services.telegram.chat_id' => '123']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true]), '*' => Http::response([], 500)]);
        $admin = User::factory()->admin()->create();

        // Solicitud
        $this->postJson('/quiero-escribir', ['nombre' => 'Ana Pérez', 'correo' => 'ana@example.com'])->assertOk();
        $solicitud = SolicitudColumnista::sole();
        Http::assertSent(fn (Request $r) => str_contains($r['text'] ?? '', route('panel.solicitudes.index')));

        // Invitación
        $this->actingAs($admin)->get('/panel/solicitudes')->assertOk()->assertSee('Ana Pérez');
        $this->post("/panel/solicitudes/{$solicitud->id}/invitar")->assertSessionHasNoErrors();
        $ana = User::where('email', 'ana@example.com')->sole();
        $token = Notification::sent($ana, InvitacionColumnista::class)->sole()->token;

        // Bienvenida
        auth()->logout();
        $this->post('/bienvenida', [
            'token' => $token, 'email' => 'ana@example.com', 'password' => 'unaClaveLarga2026', 'password_confirmation' => 'unaClaveLarga2026',
        ])->assertRedirect('/escribir');
        $this->get('/escribir')->assertOk()->assertSee('Hola, Ana');

        // Escribir y enviar
        $this->post('/escribir', ['titulo' => 'El ascensor detenido', 'contenido' => '<p>Primera versión</p>', 'imagen' => UploadedFile::fake()->image('portada.jpg'), 'accion' => 'enviar'])->assertRedirect('/escribir');
        $columna = Articulo::sole();
        Http::assertSent(fn (Request $r) => str_contains($r['text'] ?? '', route('panel.columnas.index')));

        // Devolver
        $this->actingAs($admin)->get("/panel/columnas/{$columna->id}")->assertOk()->assertSee('Primera versión');
        $this->post("/panel/columnas/{$columna->id}/devolver", ['nota_editor' => 'Falta una fuente'])->assertSessionHasNoErrors();
        Notification::assertSentTo($ana, ColumnaDevuelta::class);
        $this->get('/columnas')->assertDontSee('El ascensor detenido');

        // Corregir
        $this->actingAs($ana->fresh())->get("/escribir/{$columna->id}/editar")->assertOk()->assertSee('Falta una fuente');
        $this->put("/escribir/{$columna->id}", ['titulo' => 'El ascensor detenido', 'contenido' => '<p>Con su fuente</p>', 'accion' => 'enviar'])->assertRedirect('/escribir');

        // Aprobar
        $this->actingAs($admin)->post("/panel/columnas/{$columna->id}/aprobar")->assertSessionHasNoErrors();
        Notification::assertSentTo($ana, ColumnaAprobada::class);

        // Publicada
        auth()->logout();
        $this->get('/columnas')->assertOk()->assertSee('El ascensor detenido');
        $this->get('/articulo/el-ascensor-detenido')->assertOk()->assertSee('Con su fuente')->assertSee('Ana Pérez');
    }
}
