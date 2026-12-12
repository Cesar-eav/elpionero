<?php

namespace Tests\Feature;

use App\Models\SolicitudColumnista;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuieroEscribirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.token' => 'TOKEN', 'services.telegram.chat_id' => '123']);
    }

    private function enviar(array $extra = [])
    {
        return $this->postJson(route('quiero-escribir'), $extra + ['nombre' => 'Ana', 'correo' => 'ana@example.com']);
    }

    public function test_guarda_la_solicitud_y_avisa_por_telegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $this->enviar(['tema_propuesto' => 'Ascensores', 'sobre_mi' => '<b>arquitecta</b>'])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('solicitudes_columnista', ['nombre' => 'Ana', 'correo' => 'ana@example.com', 'estado' => 'pendiente']);
        Http::assertSent(fn (Request $r) => str_contains($r['text'], 'Quiere escribir')
            && str_contains($r['text'], 'Ascensores')
            && str_contains($r['text'], '&lt;b&gt;arquitecta'));
    }

    public function test_si_telegram_falla_igual_queda_guardada(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response('caído', 500)]);

        $this->enviar()->assertOk();
        $this->assertSame(1, SolicitudColumnista::count());
    }

    public function test_pide_whatsapp_o_correo(): void
    {
        Http::fake();

        $this->postJson(route('quiero-escribir'), ['nombre' => 'Ana'])
            ->assertStatus(422)->assertJsonValidationErrors(['correo', 'whatsapp']);
        $this->postJson(route('quiero-escribir'), ['nombre' => 'Ana', 'whatsapp' => '+56911112222'])->assertOk();
    }

    public function test_honeypot_no_guarda(): void
    {
        Http::fake();

        $this->enviar(['web' => 'spam'])->assertOk();
        $this->assertSame(0, SolicitudColumnista::count());
        Http::assertNothingSent();
    }

    public function test_el_boton_aparece_en_menu_columnas_y_pie_con_un_solo_formulario(): void
    {
        $this->withoutVite();

        $html = $this->get('/columnas')->assertOk()->getContent();

        // Menú de escritorio, menú móvil, la página y el pie
        $this->assertSame(4, substr_count($html, '<button type="button" data-quiero-escribir'));
        $this->assertSame(1, substr_count($html, 'id="quiero-escribir"'));
    }
}
