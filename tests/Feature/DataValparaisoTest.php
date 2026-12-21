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
            $this->assertContains($d['tipo'], ['lineas', 'barras', 'ficha'], $clave);
            if ($d['tipo'] === 'ficha') {
                $this->assertNotEmpty($d['filas'] ?? null, "{$clave}: la ficha no trae filas");
            } else {
                $this->assertNotEmpty($d['series'], "{$clave}: sin series");
            }
            if (isset($d['dividir'])) {
                $this->assertNotEmpty($d['unidad_fuente'] ?? null, "{$clave}: con `dividir` hay que decir la unidad de la fuente");
            }
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $d['consultado'], $clave);
            $this->assertNotEmpty($d['fuentes'], "{$clave}: sin fuentes");
            foreach ($d['fuentes'] as $fuente) {
                $this->assertNotEmpty($fuente['nombre'] ?? null, $clave);
                $this->assertStringStartsWith('https://', $fuente['url'] ?? '', $clave);
            }

            if ($d['tipo'] === 'ficha') {
                continue;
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

    public function test_las_claves_de_seccion_no_chocan_con_las_de_indicador(): void
    {
        // Comparten /data-valparaiso/{clave}
        foreach (array_keys(Datos::SECCIONES) as $seccion) {
            $this->assertNull(Datos::indicador($seccion), "La sección {$seccion} tiene la clave de un indicador");
        }
    }

    public function test_municipio_tiene_vista_propia_con_montos_y_el_explorador(): void
    {
        $this->get('/data-valparaiso/municipio')
            ->assertOk()
            ->assertSee('Municipio y ciudadanía')
            ->assertSee('$140 mil millones')          // ingreso total 2025: 139.988.933 M$
            ->assertSee('139.989')                    // el mismo, en millones, en la tabla
            ->assertSee('data-explorador', false)
            ->assertSee('"anos":[2016,', false)       // datos del explorador
            ->assertSee('Viña del Mar')
            ->assertSee('1984')                       // Plan Regulador
            ->assertSee('"@type":"CollectionPage"', false);

        // La página general enlaza a la vista propia
        $this->get('/data-valparaiso')->assertSee(route('datos.show', 'municipio'), false);
    }

    public function test_trabajo_tiene_vista_propia_con_desocupacion_y_el_explorador(): void
    {
        $this->get('/data-valparaiso/trabajo')
            ->assertOk()
            ->assertSee('Trabajo y empresas')
            ->assertSee('ago.-oct. 2026')
            ->assertSee('120.194')                    // trabajadores 2024
            ->assertSee('Transporte y almacenamiento')
            ->assertSee('data-empleo', false)
            ->assertSee('"anos":[2022,2023,2024]', false)
            ->assertSee('"@type":"CollectionPage"', false);

        $this->get('/data-valparaiso')->assertSee(route('datos.show', 'trabajo'), false);
        // Los indicadores de comuna, región y país dibujan solo la comuna; el CSV trae los tres
        $this->get('/data-valparaiso/rubros-trabajadores')->assertOk()->assertDontSee('País 2024');
        $this->assertStringContainsString('"País 2024","Transporte y almacenamiento",539533', $this->get('/data-valparaiso/rubros-trabajadores.csv')->getContent());
    }

    public function test_los_rubros_y_tamanos_copiados_cuadran_con_los_totales(): void
    {
        $datos = \App\Support\Empleo::explorador();
        $trabajadores = Datos::cifras(Datos::indicador('trabajadores-total'));
        $empresas = Datos::cifras(Datos::indicador('empresas-total'));

        foreach ($datos['anos'] as $ano) {
            foreach (['rubro', 'tamano'] as $por) {
                // Rubros y tamaños suman el total de la comuna que ya publicamos: si no, hay un error de copia
                $this->assertSame($trabajadores[$ano], array_sum($datos['vistas'][$por]['trabajadores']['valores']['comuna'][$ano]), "{$por} trabajadores {$ano}");
                $this->assertSame($empresas[$ano], array_sum($datos['vistas'][$por]['empresas']['valores']['comuna'][$ano]), "{$por} empresas {$ano}");
            }
        }
        // El indicador del año en la página general es el mismo de los rubros
        $this->assertSame(Datos::cifras(Datos::indicador('trabajadores-rubro')), array_combine(
            $datos['vistas']['rubro']['trabajadores']['categorias'],
            $datos['vistas']['rubro']['trabajadores']['valores']['comuna'][2024],
        ));
    }

    public function test_una_seccion_sin_vista_propia_lleva_a_la_pagina_general(): void
    {
        $this->get('/data-valparaiso/poblacion')->assertRedirect(route('datos.index') . '#poblacion')->assertStatus(301);
    }

    public function test_los_montos_municipales_copiados_cuadran(): void
    {
        $areas = Datos::indicador('municipio-gastos-areas');
        $programas = Datos::indicador('municipio-gastos-programas');
        $montos = Datos::indicador('municipio-ingresos-montos');

        foreach (Datos::cifras($areas, 0) as $ano => $gastoTotal) {
            // Las seis áreas de gestión suman el gasto total
            $suma = Datos::cifras($areas, 1)[$ano] + Datos::cifras($areas, 2)[$ano]
                + collect($programas['original'])->sum(fn ($s) => collect($s['puntos'])->firstWhere(0, $ano)[1]);
            $this->assertEqualsWithDelta($gastoTotal, $suma, 1, "Gasto {$ano}");
            // El gasto total es el mismo en los dos archivos que lo traen
            $this->assertSame($gastoTotal, Datos::cifras(Datos::indicador('municipio-balance'), 1)[$ano], "Balance {$ano}");
        }

        foreach (Datos::cifras($montos, 0) as $ano => $ingresoTotal) {
            $this->assertSame($ingresoTotal, Datos::cifras(Datos::indicador('municipio-balance'), 0)[$ano], "Ingreso {$ano}");
            $this->assertSame(Datos::cifras($montos, 2)[$ano], Datos::cifras(Datos::indicador('municipio-fcm'), 0)[$ano], "FCM {$ano}");
            // Las partes que da SINIM no pasan del total
            $partes = Datos::cifras($montos, 1)[$ano] + Datos::cifras($montos, 2)[$ano] + Datos::cifras($montos, 3)[$ano];
            $this->assertLessThanOrEqual($ingresoTotal, $partes, "Partes {$ano}");
            // Los porcentajes de SINIM calzan con los montos (con su redondeo)
            $porcentaje = Datos::cifras(Datos::indicador('municipio-ingresos'), 0)[$ano];
            $this->assertEqualsWithDelta($porcentaje, Datos::cifras($montos, 1)[$ano] / $ingresoTotal * 100, 0.06, "IPP {$ano}");
            // Disponibilidad por habitante de SINIM = ingreso total ÷ población proyectada (en 2018 usó otra población: ver la nota)
            if ($ano >= 2019 && $habitante = Datos::cifras(Datos::indicador('municipio-por-habitante'))[$ano] ?? null) {
                $this->assertEqualsWithDelta($habitante, $ingresoTotal / Datos::cifras(Datos::indicador('poblacion-estimada'))[$ano], 0.6, "Por habitante {$ano}");
            }
        }
    }

    public function test_los_montos_se_muestran_en_millones_y_el_csv_los_trae_como_la_fuente(): void
    {
        $balance = Datos::indicador('municipio-balance');
        $this->assertSame(139988.933, Datos::ultimo($balance)[1]);
        $this->assertStringContainsString('"Ingreso total percibido",2025,139988933,"miles de pesos (M$)"', $this->get('/data-valparaiso/municipio-balance.csv')->getContent());
        $this->assertStringContainsString('"Plan Regulador Comunal vigente, aprobado en",1984', $this->get('/data-valparaiso/municipio-planificacion.csv')->getContent());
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

    public function test_los_trimestres_moviles_van_en_orden_y_se_comparan_con_el_mismo_trimestre(): void
    {
        foreach (['desocupacion-mensual', 'informalidad'] as $clave) {
            $periodos = array_column(Datos::indicador($clave)['series'][0]['puntos'], 0);
            // El texto de la sección compara el último con el de 12 puntos antes: deben ser los mismos meses
            $this->assertGreaterThanOrEqual(13, count($periodos), $clave);
            $meses = fn ($p) => preg_replace('/\s*\d{4}/', '', $p);
            $this->assertSame($meses(last($periodos)), $meses($periodos[count($periodos) - 13]), $clave);
        }

        // Gráfico, tabla y CSV en el orden del archivo (no alfabético)
        $this->get('/data-valparaiso/desocupacion-mensual')->assertOk()
            ->assertSeeInOrder(['ago.-oct. 2025', 'sep.-nov. 2025', 'nov. 2025-ene. 2026', 'ago.-oct. 2026']);
        $this->assertStringContainsString('"Gran Valparaíso","ago.-oct. 2026",9.9', $this->get('/data-valparaiso/desocupacion-mensual.csv')->getContent());
        $this->get('/data-valparaiso')->assertSee('En el último trimestre publicado, ago.-oct. 2026');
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
