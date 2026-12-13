<?php

namespace App\Http\Controllers;

use App\Models\Noticia;

/** Páginas públicas de las noticias */
class NoticiaController extends Controller
{
    public function noticiasIndex()
    {
        $noticias = Noticia::latest('fecha_publicacion')->latest('id')->paginate(12);
        return view('noticias', compact('noticias'));
    }

    /**
     * Muestra una noticia específica por slug (vista pública).
     */
    public function showBySlug($slug)
    {
        $noticia = Noticia::where('slug', $slug)->firstOrFail();
        return view('noticia-detalle', compact('noticia'));
    }
}
