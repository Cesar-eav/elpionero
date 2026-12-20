<?php

namespace App\Http\Controllers;

use App\Models\Denuncia;
use App\Models\Editorial;
use App\Models\Entrevista;
use App\Models\Noticia;
use App\Models\Revista;
use App\Support\Columnas;
use App\Support\Datos;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    /** Todo lo público: columnas, quienes escriben, temas, números, editoriales, entrevistas, notas, Data Valparaíso y denuncias */
    public function index()
    {
        $columnas = Columnas::todas();
        $paginas = collect();
        $agregar = fn (string $enlace, $fecha = null) => $paginas->push(['enlace' => $enlace, 'fecha' => $fecha ? Carbon::parse($fecha) : null]);

        foreach (['/', 'columnas', 'temas', 'firmas', 'revistas-lista', 'editoriales', 'entrevistas', 'cable-a-tierra', 'nosotros', 'apoyanos', 'denuncias', 'denuncia', 'noticias'] as $ruta) {
            $agregar(url($ruta));
        }

        $columnas->each(fn ($c) => $agregar($c->enlace(), $c->updated_at));
        Columnas::porTema($columnas)->each(fn ($t) => $agregar($t['tema']->enlace(), $t['columnas']->max('updated_at')));
        Columnas::porFirma($columnas)->filter(fn ($f) => $f['firma']['enlace'])
            ->each(fn ($f) => $agregar($f['firma']['enlace'], $f['columnas']->max('updated_at')));

        foreach ([Revista::publicadas(), Editorial::publicadas(), Entrevista::query(), Noticia::query()] as $consulta) {
            $consulta->get()->each(fn ($m) => $agregar($m->enlace(), $m->updated_at));
        }

        $agregar(route('datos.index'), Datos::todos()->max('consultado'));
        Datos::todos()->each(fn ($d) => $agregar(Datos::enlace($d), $d['consultado']));

        Denuncia::where('estado', 'aprobada')->get()->each(fn ($d) => $agregar(route('denuncia.show', $d), $d->updated_at));

        return response()->view('sitemap', ['paginas' => $paginas->unique('enlace')])->header('Content-Type', 'application/xml');
    }

    public function noticias()
    {
        $noticias = Noticia::orderBy('fecha_publicacion', 'desc')->get();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';

        foreach ($noticias as $noticia) {
            $xml .= '<url>';
            $xml .= '<loc>' . url('noticia/' . $noticia->slug) . '</loc>';
            $xml .= '<news:news>';
            $xml .= '<news:publication>';
            $xml .= '<news:name>El Pionero de Valparaíso</news:name>';
            $xml .= '<news:language>es</news:language>';
            $xml .= '</news:publication>';
            $xml .= '<news:publication_date>' . $noticia->fecha_publicacion->toIso8601String() . '</news:publication_date>';
            $xml .= '<news:title>' . htmlspecialchars($noticia->titulo) . '</news:title>';
            $xml .= '</news:news>';
            $xml .= '<lastmod>' . $noticia->updated_at->toIso8601String() . '</lastmod>';
            $xml .= '<changefreq>monthly</changefreq>';
            $xml .= '<priority>0.8</priority>';
            $xml .= '</url>';
        }

        $xml .= '</urlset>';

        return response($xml, 200)
            ->header('Content-Type', 'application/xml');
    }
}
