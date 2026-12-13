<?php

namespace App\Http\Controllers;

use App\Models\Revista;

class RevistaController extends Controller
{
    /** Enlace antiguo: antes se armaba un PDF al vuelo; hoy lleva al PDF impreso, o a la página del número */
    public function generarPDF(Revista $revista)
    {
        abort_unless($revista->publicada || auth()->user()?->esAdmin(), 404);

        return redirect()->to($revista->enlacePdf('download') ?? $revista->enlace());
    }
}
