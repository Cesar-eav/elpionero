<?php

namespace Tests\Feature;

use App\Support\PaseoDocumentos;
use App\Support\PaseoGlosario;
use Tests\TestCase;

class PaseoMapaTest extends TestCase
{
    private function mapa(): array
    {
        return require resource_path('data/paseo-mapa.php');
    }

    private function geojson(): array
    {
        return json_decode(file_get_contents(resource_path('data/paseo-mapa.geojson')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_la_pagina_muestra_cada_parada_y_sus_datos(): void
    {
        $respuesta = $this->get(route('paseo.mapa'))->assertOk();

        foreach ($this->mapa()['zonas'] as $z) {
            $respuesta->assertSee('id="zona-' . $z['id'] . '"', false)->assertSee($z['nombre']);
        }
        $respuesta->assertSee('id="mapa-datos"', false)->assertSee('leaflet@1.9.4', false);
    }

    public function test_cada_zona_tiene_geometria_y_cada_geometria_su_zona(): void
    {
        $zonas = array_column($this->mapa()['zonas'], 'id');
        $geo = array_map(fn ($f) => $f['properties']['id'], $this->geojson()['features']);

        $this->assertEqualsCanonicalizing($zonas, $geo);
    }

    public function test_los_datos_de_cada_zona_son_validos(): void
    {
        foreach ($this->mapa()['zonas'] as $z) {
            $this->assertContains($z['grupo'], ['epv', 'fisco', 'nadie', 'referencia'], $z['id']);
            $this->assertContains($z['certeza'], ['documento', 'deduccion', 'sin_info'], $z['id']);
            [$lat, $lon] = $z['punto'];
            $this->assertTrue($lat > -33.05 && $lat < -33.02 && $lon > -71.62 && $lon < -71.58, "Punto fuera del borde: {$z['id']}");
            $this->assertNotEmpty($z['fuentes'], "La zona {$z['id']} no tiene fuentes");
        }
    }

    public function test_las_fuentes_apuntan_a_documentos_existentes(): void
    {
        foreach ($this->mapa()['zonas'] as $z) {
            foreach ($z['fuentes'] as $f) {
                if (isset($f['url'])) {
                    $this->assertStringStartsWith('https://', $f['url']);

                    continue;
                }
                $doc = PaseoDocumentos::porId($f['doc']);
                $this->assertNotNull($doc, "La zona {$z['id']} cita un documento que no existe: {$f['doc']}");
                if (isset($f['pagina']) && is_int($doc['paginas'])) {
                    $this->assertLessThanOrEqual($doc['paginas'], $f['pagina'], "{$z['id']}: página fuera del documento {$f['doc']}");
                }
                $this->assertTrue(isset($f['cita']) || isset($f['nota']), "{$z['id']}: la fuente {$f['doc']} no tiene cita ni nota");
            }
        }
    }

    public function test_las_marcas_del_mapa_existen_en_el_glosario(): void
    {
        $datos = $this->mapa();
        array_walk_recursive($datos, function ($valor) {
            if (is_string($valor)) {
                foreach (PaseoGlosario::marcas($valor) as $id) {
                    $this->assertTrue(PaseoGlosario::existe($id), "La marca [[{$id}]] no está en paseo-glosario.php");
                }
            }
        });
    }

    public function test_las_paginas_del_paseo_enlazan_al_mapa(): void
    {
        foreach (['paseo.index', 'paseo.documentos', 'paseo.propuesta'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee(route('paseo.mapa'), false);
        }
    }

    public function test_la_ficha_del_ord_4614_dice_que_el_mapa_parte_en_la_tornamesa(): void
    {
        $ord = PaseoDocumentos::porId('ord-4614');

        $this->assertStringNotContainsString('desde el sector Barón', implode(' ', $ord['puntos']));
        $this->assertStringContainsString('Tornamesa', $ord['imagen']['pie']);
    }
}
