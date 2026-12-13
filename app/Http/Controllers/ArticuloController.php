<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Support\Columnas;

/** Páginas públicas de una columna y de quien la firma */
class ArticuloController extends Controller
{
    public function showArticulo($slug)
    {
        $columna = Articulo::publicadas()->where('slug', $slug)->with(['revista.tema', 'columnista', 'coautores', 'tema'])->firstOrFail();

        return view('inicio.articulo', ['columna' => $columna, 'relacionadas' => Columnas::relacionadas($columna)]);
    }

    /** Ficha pública de quien escribe: todas sus columnas, también las que firma con otras personas */
    public function showColumnista($id)
    {
        $columnista = Columnista::findOrFail($id);
        $columnas = Columnas::todas()->filter(fn ($c) => collect($c->firmas())->contains('enlace', $columnista->enlace()))->values();

        return view('inicio.columnista', compact('columnista', 'columnas'));
    }
}
