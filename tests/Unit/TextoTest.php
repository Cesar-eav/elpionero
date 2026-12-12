<?php

namespace Tests\Unit;

use App\Support\Texto;
use PHPUnit\Framework\TestCase;

class TextoTest extends TestCase
{
    public function test_separa_los_parrafos_pegados_en_uno_solo(): void
    {
        $this->assertSame('<p>Uno.</p><p>Dos.</p>', Texto::parrafos("<p>Uno.\n\n\nDos.</p>"));
        $this->assertSame('<p class="x">Uno.</p><p class="x">Dos.</p>', Texto::parrafos("<p class=\"x\">Uno. \r\n \r\nDos.</p>"));
    }

    public function test_no_deja_etiquetas_abiertas_al_separar(): void
    {
        $this->assertSame(
            '<p><strong>Uno</strong></p><p><strong>dos</strong> tres</p>',
            Texto::parrafos("<p><strong>Uno\n\ndos</strong> tres</p>")
        );
    }

    public function test_une_renglones_de_pdf_y_respeta_saltos_de_lista(): void
    {
        $renglon = 'Valparaíso como capital regional enfrenta a tiempo completo';
        $this->assertSame("<p>{$renglon} {$renglon} fin.</p>", Texto::parrafos("<p>{$renglon}\n{$renglon}\nfin.</p>"));
        $this->assertSame('<p>Propuestas:<br>• Una<br>• Dos</p>', Texto::parrafos("<p>Propuestas:\n• Una\n• Dos</p>"));
    }

    public function test_saca_los_parrafos_vacios_y_conserva_el_resto(): void
    {
        $this->assertSame('<p>Uno</p><p><img src="a.jpg"></p>', Texto::parrafos('<p>Uno</p><p><br></p><p><span> &nbsp;</span></p><p><img src="a.jpg"></p>'));
    }

    public function test_extracto_termina_en_palabra_completa(): void
    {
        $this->assertSame('Los ascensores, las plazas…', Texto::extracto('<p>Los ascensores, las plazas, las escaleras</p>', 30));
        $this->assertSame('Uno. Dos & tres', Texto::extracto('<p>Uno.</p><p>Dos &amp; tres</p>', 50));
    }
}
