<?php

namespace Tests\Unit;

use App\Support\Grafico;
use PHPUnit\Framework\TestCase;

class GraficoTest extends TestCase
{
    public function test_formato_chileno_y_signos(): void
    {
        $this->assertSame('1.234.567', Grafico::numero(1234567));
        $this->assertSame('20,4', Grafico::numero(20.4, 1));
        $this->assertSame('+4,4', Grafico::conSigno(4.4));
        $this->assertSame('−3,9', Grafico::conSigno(-3.9));
        $this->assertSame('0,0', Grafico::conSigno(-0.01));
        $this->assertSame('280 mil', Grafico::corto(280000));
        $this->assertSame('18,2 mil', Grafico::corto(18200));
        $this->assertSame('11 mill.', Grafico::corto(11000000));
    }

    public function test_variacion(): void
    {
        $this->assertEqualsWithDelta(-3.95, Grafico::variacion(296655, 284938), 0.01);
        $this->assertNull(Grafico::variacion(0, 5));
    }

    public function test_marcas_redondas_que_cubren_los_datos(): void
    {
        $marcas = Grafico::marcas(272000, 300000);
        $this->assertSame([270000.0, 280000.0, 290000.0, 300000.0], $marcas);

        $this->assertSame([0.0, 5.0, 10.0, 15.0, 20.0], Grafico::marcas(0, 18.3));
        $this->assertLessThanOrEqual(-3.9, Grafico::marcas(-3.9, 5.2)[0]);
        $this->assertNotEmpty(Grafico::marcas(5, 5)); // un solo valor no rompe
    }

    public function test_posiciones_y_trazo(): void
    {
        $this->assertSame(50.0, Grafico::posicion(5, 0, 10));
        $this->assertSame(50.0, Grafico::posicion(3, 3, 3));
        $this->assertSame('0,100 100,0', Grafico::trazo([[2000, 0], [2010, 10]], 2000, 2010, 0, 10));
    }

    public function test_colores_destacan_la_comuna_o_la_ultima_serie(): void
    {
        $this->assertSame([Grafico::DESTACADO, '#111111', '#8f877b'], Grafico::colores(['Comuna de Valparaíso', 'Región', 'País']));
        $this->assertSame(['#111111', Grafico::DESTACADO], Grafico::colores(['Censo 2017', 'Censo 2024']));
    }
}
