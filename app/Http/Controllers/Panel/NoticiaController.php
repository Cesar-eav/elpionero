<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\Concerns\GuardaPublicaciones;
use App\Models\Noticia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticiaController extends Controller
{
    use GuardaPublicaciones;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $noticias = Noticia::query()
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('resumen', 'like', "%{$q}%")
                ->orWhere('cuerpo', 'like', "%{$q}%")))
            ->latest('fecha_publicacion')->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.noticias.index', compact('noticias'));
    }

    public function create(): View
    {
        return view('panel.noticias.form', ['noticia' => new Noticia(['fecha_publicacion' => now('America/Santiago')->toDateString()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guardar(new Noticia, $this->validar($request), 'cuerpo', ['imagen'], 'noticias');

        return redirect()->route('panel.noticias.index')->with('status', 'Noticia creada.');
    }

    public function edit(Noticia $noticia): View
    {
        return view('panel.noticias.form', compact('noticia'));
    }

    public function update(Request $request, Noticia $noticia): RedirectResponse
    {
        $this->guardar($noticia, $this->validar($request), 'cuerpo', ['imagen'], 'noticias');

        return redirect()->route('panel.noticias.index')->with('status', 'Noticia guardada.');
    }

    public function destroy(Noticia $noticia): RedirectResponse
    {
        $noticia->delete();
        $this->borrarArchivos([$noticia->imagen]);

        return redirect()->route('panel.noticias.index')->with('status', 'Noticia borrada.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => 'required|string|max:255',
            'resumen' => 'nullable|string|max:500',
            'cuerpo' => 'required|string|max:60000',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'fecha_publicacion' => 'required|date',
        ]);
    }
}
