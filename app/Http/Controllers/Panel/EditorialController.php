<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\Concerns\GuardaPublicaciones;
use App\Models\Editorial;
use App\Models\Revista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EditorialController extends Controller
{
    use GuardaPublicaciones;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $revista = (int) $request->query('revista_id');

        $editoriales = Editorial::with('revista')
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('contenido', 'like', "%{$q}%")))
            ->when($revista, fn ($consulta) => $consulta->where('revista_id', $revista))
            ->latest()->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.editoriales.index', ['editoriales' => $editoriales, 'revistas' => $this->revistas()]);
    }

    public function create(): View
    {
        return view('panel.editoriales.form', ['editorial' => new Editorial, 'revistas' => $this->revistas()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guardar(new Editorial, $this->validar($request), 'contenido');

        return redirect()->route('panel.editoriales.index')->with('status', 'Editorial creada.');
    }

    public function edit(Editorial $editorial): View
    {
        return view('panel.editoriales.form', ['editorial' => $editorial, 'revistas' => $this->revistas()]);
    }

    public function update(Request $request, Editorial $editorial): RedirectResponse
    {
        $this->guardar($editorial, $this->validar($request, $editorial), 'contenido');

        return redirect()->route('panel.editoriales.index')->with('status', 'Editorial guardada.');
    }

    public function destroy(Editorial $editorial): RedirectResponse
    {
        $editorial->delete();

        return redirect()->route('panel.editoriales.index')->with('status', 'Editorial borrada.');
    }

    /** id => «Nº 9 · Abril 2026 — Título», la más nueva primero */
    private function revistas(): array
    {
        return Revista::latest('fecha_publicacion')->latest('id')->get()
            ->mapWithKeys(fn (Revista $r) => [$r->id => "{$r->etiqueta()} — {$r->titulo}"])
            ->all();
    }

    private function validar(Request $request, ?Editorial $editorial = null): array
    {
        return $request->validate([
            'revista_id' => 'required|exists:revistas,id',
            'titulo' => ['required', 'string', 'max:255', Rule::unique('editorials', 'titulo')->ignore($editorial?->id)],
            'contenido' => 'required|string|max:60000',
        ], ['titulo.unique' => 'Ya hay una editorial con ese título.']);
    }
}
