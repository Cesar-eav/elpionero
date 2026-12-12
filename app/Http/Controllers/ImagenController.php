<?php

namespace App\Http\Controllers;

use App\Support\Imagen;
use Illuminate\Support\Facades\Storage;

class ImagenController extends Controller
{
    public function __invoke(string $tamano, string $ruta)
    {
        $tamano = $tamano === Imagen::SOCIAL ? $tamano : (int) $tamano;
        $disco = Storage::disk('public');

        abort_unless(Imagen::admite($ruta, $tamano) && $disco->exists($ruta), 404);

        return response()->file($disco->path(Imagen::generar($ruta, $tamano)), [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
}
