<?php

namespace App\Http\Controllers;

use App\Support\Datos;

/** Data Valparaíso: la ficha de la ciudad en cifras y la descarga de cada indicador */
class DatosController extends Controller
{
    public function index()
    {
        return view('datos.index', ['secciones' => Datos::secciones()]);
    }

    public function csv(string $clave)
    {
        $indicador = Datos::indicador($clave) ?? abort(404);

        return response(Datos::csv($indicador), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"data-valparaiso-{$clave}.csv\"",
        ]);
    }
}
