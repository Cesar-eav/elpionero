<?php

namespace Tests\Feature;

use App\Support\Imagen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImagenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::disk('public')->put('columnistas/foto grande.jpg', UploadedFile::fake()->image('f.jpg', 2000, 1000)->getContent());
    }

    public function test_reduce_la_foto_y_despues_enlaza_la_copia(): void
    {
        $this->assertStringContainsString('/img/480/', Imagen::url('columnistas/foto grande.jpg', 480));

        $this->get('/img/480/columnistas/foto%20grande.jpg')->assertOk()->assertHeader('Content-Type', 'image/webp');

        $copia = Storage::disk('public')->path('derivadas/480/columnistas/foto grande.jpg.webp');
        $this->assertSame([480, 240], array_slice(getimagesize($copia), 0, 2));
        $this->assertStringEndsWith('/storage/derivadas/480/columnistas/foto%20grande.jpg.webp', Imagen::url('columnistas/foto grande.jpg', 480));
    }

    public function test_tarjeta_para_compartir(): void
    {
        $this->get('/img/social/columnistas/foto%20grande.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $copia = Storage::disk('public')->path('derivadas/social/columnistas/foto grande.jpg.jpg');
        $this->assertSame([1200, 630], array_slice(getimagesize($copia), 0, 2));
    }

    public function test_no_agranda_fotos_chicas(): void
    {
        Storage::disk('public')->put('chica.png', UploadedFile::fake()->image('c.png', 300, 200)->getContent());
        Imagen::generar('chica.png', 960);
        $this->assertSame(300, getimagesize(Storage::disk('public')->path('derivadas/960/chica.png.webp'))[0]);
    }

    public function test_una_foto_danada_usa_la_original(): void
    {
        Storage::disk('public')->put('rota.jpg', 'esto no es una foto');
        $this->assertSame('rota.jpg', Imagen::generar('rota.jpg', 480));
    }

    public function test_solo_fotos_y_tamanos_previstos(): void
    {
        Storage::disk('public')->put('Ediciones/revista.pdf', 'pdf');

        foreach ([
            '/img/481/columnistas/foto%20grande.jpg',
            '/img/480/Ediciones/revista.pdf',
            '/img/480/no-existe.jpg',
            '/img/480/..%2F..%2F.env',
            '/img/480/../../../.env',
            '/img/480/derivadas/480/x.webp',
        ] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
    }
}
