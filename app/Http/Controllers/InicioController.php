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


use Illuminate\Http\Request;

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
        $numero?->load(['articulosPublicados.columnista', 'editorial']);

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

    public function proximosNumeros()
    {
        $columnas = Articulo::publicadas()->with(['revista', 'columnista'])->inRandomOrder()->get();
        return view('inicio.proxnumero', compact('columnas'));
    }

    public function nosotros()
    {
        return view('inicio.nosotros');
    }

    public function editoriales()
    {
        $editoriales = Editorial::with('revista')
            ->latest()
            ->paginate(12);

        return view('inicio.editoriales', compact('editoriales'));
    }

    public function showEditorial($slug)
    {
        $editorial = Editorial::with('revista')->where('slug', $slug)->firstOrFail();
        $otrasEditoriales = Editorial::with('revista')
            ->where('id', '!=', $editorial->id)
            ->latest()
            ->limit(4)
            ->get();

        return view('inicio.editorial', compact('editorial', 'otrasEditoriales'));
    }

    public function entrevistas()
    {
        $entrevistas = Entrevista::latest()
            ->paginate(12);

        return view('inicio.entrevistas', compact('entrevistas'));
    }

    public function showEntrevista($slug)
    {
        $entrevista = Entrevista::where('slug', $slug)->firstOrFail();
        $otrasEntrevistas = Entrevista::where('id', '!=', $entrevista->id)
            ->latest()
            ->limit(4)
            ->get();

        return view('inicio.entrevista', compact('entrevista', 'otrasEntrevistas'));
    }

    public function cableATierra()
    {
        $articulos = CableATierra::where('publicado', true)->latest('fecha_publicacion')
            ->paginate(12);

        return view('inicio.cable-a-tierra', compact('articulos'));
    }

    public function showCableATierra($slug)
    {
        $columna = CableATierra::publicadas()->with('tema')->where('slug', $slug)->firstOrFail();

        return view('inicio.articulo', ['columna' => $columna, 'relacionadas' => Columnas::relacionadas($columna)]);
    }

    public function revistas()
    {
        $revistas = Revista::publicadas()
            ->withCount(['articulos' => fn ($q) => $q->where('estado', Articulo::APROBADA)])
            ->latest()
            ->paginate(12);

        return view('inicio.revistas', compact('revistas'));
    }

    public function showRevista($slug)
    {
        $revista = Revista::publicadas()->where('slug', $slug)->firstOrFail();
        $articulos = $revista->articulosPublicados()->with('columnista')->orderByDesc('created_at')->get();

        return view('inicio.revista-detalle', compact('revista', 'articulos'));
    }

}
