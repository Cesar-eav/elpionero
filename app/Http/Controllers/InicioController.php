<?php

namespace App\Http\Controllers;
use App\Models\Articulo;
use App\Models\Editorial;
use App\Models\Entrevista;
use App\Models\CableATierra;
use App\Models\Revista;
use App\Models\Denuncia;
use App\Models\Tema;
use App\Support\Columnas;
use App\Support\Pindoor;

class InicioController extends Controller
{
    public function inicio()
    {
        $columnas = Columnas::todas();

        // Último número que ya tiene columnas en el sitio
        $numero = Revista::publicadas()
            ->whereHas('articulosPublicados')
            ->orderByDesc('fecha_publicacion')
            ->first();
        $numero?->load(['articulosPublicados.columnista', 'articulosPublicados.coautores', 'editorial']);

        return view('inicio.inicio', [
            'columnas' => $columnas,
            'numero' => $numero,
            'temas' => Columnas::porTema($columnas),
            'firmas' => Columnas::porFirma($columnas)->pluck('firma'),
            'totalNumeros' => Revista::publicadas()->count(),
            'entrevista' => Entrevista::orderByDesc('fecha_publicacion')->first(),
            'editorial' => Editorial::publicadas()->with('revista')->get()->sortByDesc('revista.fecha_publicacion')->first(),
            'denuncias' => Denuncia::where('estado', 'aprobada')->whereNotNull('slug')->where('slug', '!=', '')
                ->latest('approved_at')->take(3)->get(),
            'panoramas' => Pindoor::panoramas(3),
        ]);
    }

    public function temas()
    {
        return view('inicio.temas', ['temas' => Columnas::porTema(Columnas::todas())]);
    }

    public function showTema(string $slug)
    {
        return $this->listado(Tema::where('slug', $slug)->firstOrFail());
    }

    public function columnas()
    {
        return $this->listado();
    }

    private function listado(?Tema $tema = null)
    {
        $todas = Columnas::todas();

        return view('inicio.columnas', [
            'tema' => $tema,
            'temas' => Columnas::porTema($todas),
            'columnas' => Columnas::paginadas($tema ? $todas->filter(fn ($c) => $c->temaEfectivo()?->is($tema))->values() : $todas),
        ]);
    }

    public function firmas()
    {
        // Quienes tienen retrato van primero
        $firmas = Columnas::porFirma(Columnas::todas())->sortBy(fn ($f) => empty($f['firma']['foto']));

        return view('inicio.firmas', compact('firmas'));
    }

    public function nosotros()
    {
        return view('inicio.nosotros');
    }

    public function editoriales()
    {
        $editoriales = Editorial::publicadas()->with('revista')->get()->sortByDesc(fn ($e) => $e->fecha());

        return view('inicio.editoriales', compact('editoriales'));
    }

    public function showEditorial($slug)
    {
        $editorial = Editorial::publicadas()->with('revista.tema')->where('slug', $slug)->firstOrFail();
        $otras = Editorial::publicadas()->with('revista')->whereKeyNot($editorial->id)->get()->sortByDesc(fn ($e) => $e->fecha())->take(3);

        return view('inicio.editorial', compact('editorial', 'otras'));
    }

    public function entrevistas()
    {
        return view('inicio.entrevistas', ['entrevistas' => Entrevista::latest('fecha_publicacion')->paginate(12)]);
    }

    public function showEntrevista($slug)
    {
        $entrevista = Entrevista::where('slug', $slug)->firstOrFail();
        $otras = Entrevista::whereKeyNot($entrevista->id)->latest('fecha_publicacion')->limit(3)->get();

        return view('inicio.entrevista', compact('entrevista', 'otras'));
    }

    public function cableATierra()
    {
        $columnas = CableATierra::publicadas()->with('tema')->latest('fecha_publicacion')->latest('id')->paginate(12);

        return view('inicio.cable-a-tierra', compact('columnas'));
    }

    public function showCableATierra($slug)
    {
        $columna = CableATierra::publicadas()->with('tema')->where('slug', $slug)->first();

        // Los que firmaba una persona pasaron a columnas con el mismo slug
        if (! $columna) {
            return redirect(Articulo::publicadas()->where('slug', $slug)->firstOrFail()->enlace(), 301);
        }

        return view('inicio.articulo', ['columna' => $columna, 'relacionadas' => Columnas::relacionadas($columna)]);
    }

    public function revistas()
    {
        $revistas = Revista::publicadas()->withCount('articulosPublicados')->orderByDesc('fecha_publicacion')->get();

        return view('inicio.revistas', compact('revistas'));
    }

    public function showRevista($slug)
    {
        $revista = Revista::publicadas()->with(['tema', 'editorial'])->where('slug', $slug)->firstOrFail();
        $columnas = $revista->articulosPublicados()->with(['columnista', 'coautores'])->orderBy('id')->get();

        // El número anterior y el siguiente, para recorrer la colección
        $coleccion = Revista::publicadas()->orderBy('fecha_publicacion')->get();
        $lugar = $coleccion->search(fn ($r) => $r->is($revista));

        return view('inicio.revista-detalle', [
            'revista' => $revista,
            'columnas' => $columnas,
            'anterior' => $lugar > 0 ? $coleccion[$lugar - 1] : null,
            'siguiente' => $coleccion[$lugar + 1] ?? null,
        ]);
    }
}
