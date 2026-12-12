<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Cuidemos el Paseo se mudó a su propio sitio: las URLs viejas redirigen con 301 (routes/web.php). */
class PaseoRedireccionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paseo.url' => 'https://cuidemoselpaseo.cl']);
    }

    public function test_las_paginas_viejas_redirigen_301_a_la_misma_pagina_del_sitio_nuevo(): void
    {
        $this->get('/cuidemoselpaseo')->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/');

        foreach (['manifiesto', 'documentos', 'propuesta', 'mapa', 'galeria'] as $pagina) {
            $this->get("/cuidemoselpaseo/{$pagina}")->assertStatus(301)->assertRedirect("https://cuidemoselpaseo.cl/{$pagina}");
        }
    }

    public function test_una_subpagina_que_nunca_existio_da_404(): void
    {
        $this->get('/cuidemoselpaseo/no-existe')->assertNotFound();
    }

    public function test_los_archivos_viejos_redirigen_a_su_copia_en_el_sitio_nuevo(): void
    {
        $this->get('/cuidemos_el_paseo/documentos/Oficio%20N%C2%B0%20236-1.pdf')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/archivos/documentos/Oficio%20N%C2%B0%20236-1.pdf');
        $this->get('/cuidemos_el_paseo/documentos/parque_baron/actas/Acta%2013_Comite%20Gesti%C3%B3n%2009%20Marzo%202023.pdf')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/archivos/documentos/parque_baron/actas/Acta%2013_Comite%20Gesti%C3%B3n%2009%20Marzo%202023.pdf');
        $this->get('/cuidemos_el_paseo/galeria/web/20241229_113859-800.webp')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/archivos/galeria/20241229_113859-800.webp');
        $this->get('/cuidemos_el_paseo/drone/banner/fondo-1.webp')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/archivos/banner/fondo-1.webp');
        $this->get('/cuidemos_el_paseo/galeria/Fotos/20260822_103432.jpg')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/');
        $this->get('/logo_cuidemoselpaseo.jpeg')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/logo_cuidemoselpaseo.jpeg');
    }

    public function test_los_documentos_con_datos_personales_no_redirigen_a_ninguna_parte(): void
    {
        $this->get('/cuidemos_el_paseo/documentos/parque_baron/Solicitud_AP024T0001549.pdf')->assertNotFound();
        $this->get('/cuidemos_el_paseo/documentos/ORD_4614.pdf')->assertNotFound();
        // La copia con el correo tapado sí
        $this->get('/cuidemos_el_paseo/documentos/ORD_4614-publico.pdf')
            ->assertStatus(301)->assertRedirect('https://cuidemoselpaseo.cl/archivos/documentos/ORD_4614-publico.pdf');
    }

    public function test_el_formulario_viejo_ya_no_existe(): void
    {
        $this->post('/cuidemoselpaseo/contacto', ['nombre' => 'Ana'])->assertNotFound();
    }
}
