<?php

namespace Tests\Feature;

use App\Support\Datos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Data Valparaíso: cada cifra con su fuente, la página y la descarga en CSV */
class DataValparaisoTest extends TestCase
{
    use RefreshDatabase, CreaColumnas;

    public function test_cada_indicador_trae_fuente_fecha_y_series_bien_armadas(): void
    {
        $todos = Datos::todos();
        $this->assertNotEmpty($todos);

        foreach ($todos as $clave => $d) {
            $this->assertFileExists(Datos::carpeta() . "/{$clave}.json", 'La clave debe calzar con el nombre del archivo');
            foreach (['titulo', 'unidad', 'origen', 'consultado'] as $campo) {
                $this->assertNotEmpty($d[$campo] ?? null, "{$clave}: falta {$campo}");
            }
            $this->assertContains($d['tipo'], ['lineas', 'barras'], $clave);
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $d['consultado'], $clave);
            $this->assertNotEmpty($d['fuentes'], "{$clave}: sin fuentes");
            foreach ($d['fuentes'] as $fuente) {
                $this->assertNotEmpty($fuente['nombre'] ?? null, $clave);
                $this->assertStringStartsWith('https://', $fuente['url'] ?? '', $clave);
            }

            // En barras, todas las series con las mismas categorías y en el mismo orden (las barras lo suponen)
            $categorias = array_column($d['original'][0]['puntos'], 0);
            foreach ($d['original'] as $serie) {
                if ($d['tipo'] === 'barras') {
                    $this->assertSame($categorias, array_column($serie['puntos'], 0), "{$clave}: {$serie['nombre']}");
                }
                foreach ($serie['puntos'] as $punto) {
                    $this->assertIsNumeric($punto[1], $clave);
                }
            }
        }
    }

    public function test_todas_las_secciones_apuntan_a_indicadores_que_existen(): void
    {
        foreach (Datos::SECCIONES as [$titulo, $claves]) {
            foreach ($claves as $clave) {
                $this->assertNotNull(Datos::indicador($clave), "{$titulo}: no existe {$clave}");
            }
        }
    }

    public function test_la_pagina_muestra_las_cifras_con_su_fuente(): void
    {
        $this->get('/data-valparaiso')
            ->assertOk()
            ->assertSee('Data Valparaíso')
            ->assertSee('284.938')                // Censo 2024
            ->assertSee('70.438')                 // 1865, la serie histórica
            ->assertSee('−3,9 %', false)
            ->assertSee('20,4 %', false)          // CASEN 2024
            ->assertSee('Otros rubros')           // rubros agrupados
            ->assertSee('bcn.cl/siit/reportescomunales', false)
            ->assertSee(route('datos.csv', 'poblacion-historica'), false)
            ->assertSee(route('datos.show', 'pobreza-serie'), false)
            ->assertDontSee('noindex', false);
    }

    public function test_cada_indicador_tiene_su_pagina_con_datos_estructurados(): void
    {
        foreach (Datos::todos()->keys() as $clave) {
            $this->get("/data-valparaiso/{$clave}")->assertOk()->assertSee('"@type":"Dataset"', false);
        }

        $this->get('/data-valparaiso/no-existe')->assertNotFound();
    }

    public function test_cada_seccion_muestra_las_columnas_de_sus_temas(): void
    {
        $tema = \App\Models\Tema::create(['nombre' => 'Reactivación económica', 'slug' => 'reactivacion-economica', 'orden' => 1]);
        $columnista = \App\Models\Columnista::create(['nombre' => 'Ana Pérez', 'email' => 'ana@ejemplo.cl']);
        $this->columna($columnista, ['titulo' => 'El puerto que queremos', 'estado' => \App\Models\Articulo::APROBADA])
            ->forceFill(['tema_id' => $tema->id])->save();

        $this->get('/data-valparaiso')->assertSee('El puerto que queremos');
        $this->get('/data-valparaiso/trabajadores-rubro')->assertSee('El puerto que queremos');
        $this->get('/data-valparaiso/puerto-toneladas')->assertDontSee('El puerto que queremos');
        $this->get('/data-valparaiso/fecundidad')->assertDontSee('El puerto que queremos');
    }

    public function test_el_csv_trae_los_mismos_numeros_que_el_archivo(): void
    {
        $respuesta = $this->get('/data-valparaiso/poblacion-historica.csv')->assertOk();

        $this->assertStringContainsString('text/csv', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString("serie,x,valor,unidad", $respuesta->getContent());
        $this->assertStringContainsString('"Comuna de Valparaíso",2024,284938,personas', $respuesta->getContent());

        // El CSV de un indicador agrupado trae todos los rubros, no solo los mayores
        $this->assertStringContainsString('Minas y canteras', $this->get('/data-valparaiso/trabajadores-rubro.csv')->getContent());

        $this->get('/data-valparaiso/no-existe.csv')->assertNotFound();
    }

    public function test_el_comando_de_la_bcn_guarda_las_tablas_sin_tocar_los_datos(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Http::fake(['www.bcn.cl/*' => \Illuminate\Support\Facades\Http::response(
            '<html><body>Reporte Comunal | 2027<h3>1.1 Población total</h3><table><tr><th>Unidad</th><th>Censo 2024</th></tr>'
            . '<tr><td>Comuna de Valparaíso</td><td>284.938</td></tr></table><p>Fuente: INE</p></body></html>'
        )]);
        $antes = Datos::todos()->toArray();

        $this->artisan('datos:bcn 2027')->assertSuccessful();

        $texto = \Illuminate\Support\Facades\Storage::disk('local')->get('datos-crudos/bcn-2027.txt');
        $this->assertStringContainsString("## [0] 1.1 Población total\nUnidad | Censo 2024\nComuna de Valparaíso | 284.938\n   Fuente: INE", $texto);
        $this->assertSame($antes, Datos::todos()->toArray());
    }
}
