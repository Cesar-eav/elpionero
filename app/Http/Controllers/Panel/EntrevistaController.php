<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\Concerns\GuardaPublicaciones;
use App\Models\Entrevista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EntrevistaController extends Controller
{
    use GuardaPublicaciones;

    private const IMAGENES = ['imagen', 'imagen_desktop'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $entrevistas = Entrevista::query()
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('entrevistado', 'like', "%{$q}%")
                ->orWhere('cargo', 'like', "%{$q}%")
                ->orWhere('contenido', 'like', "%{$q}%")))
            ->latest('fecha_publicacion')->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.entrevistas.index', compact('entrevistas'));
    }

    public function create(): View
    {
        return view('panel.entrevistas.form', ['entrevista' => new Entrevista(['fecha_publicacion' => now('America/Santiago')->toDateString()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guardar(new Entrevista, $this->validar($request), 'contenido', self::IMAGENES, 'entrevistas');

        return redirect()->route('panel.entrevistas.index')->with('status', 'Entrevista creada.');
    }

    public function edit(Entrevista $entrevista): View
    {
        return view('panel.entrevistas.form', compact('entrevista'));
    }

    public function update(Request $request, Entrevista $entrevista): RedirectResponse
    {
        $this->guardar($entrevista, $this->validar($request), 'contenido', self::IMAGENES, 'entrevistas');

        return redirect()->route('panel.entrevistas.index')->with('status', 'Entrevista guardada.');
    }

    public function destroy(Entrevista $entrevista): RedirectResponse
    {
        $entrevista->delete();
        $this->borrarArchivos([$entrevista->imagen, $entrevista->imagen_desktop]);

        return redirect()->route('panel.entrevistas.index')->with('status', 'Entrevista borrada.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'titulo' => 'required|string|max:255',
            'entrevistado' => 'required|string|max:255',
            'cargo' => 'nullable|string|max:255',
            'contenido' => 'required|string|max:60000',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'imagen_desktop' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'fecha_publicacion' => 'required|date',
            'ideas_clave' => 'nullable|array|max:3',
            'ideas_clave.*' => 'nullable|string|max:300',
        ]);

        // Ideas clave: opcionales; las vacías no cuentan y sin ninguna no hay recuadro
        $ideas = array_values(array_filter(array_map(fn ($idea) => trim((string) $idea), $datos['ideas_clave'] ?? []), fn ($idea) => $idea !== ''));
        $datos['ideas_clave'] = $ideas ?: null;

        return $datos;
    }
}
