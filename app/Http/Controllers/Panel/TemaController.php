<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Tema;
use App\Support\Columnas;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Temas del sitio (/temas). Todo en una página; `?editar={id}` carga un tema en el formulario. */
class TemaController extends Controller
{
    public function index(Request $request): View
    {
        $temas = $this->ordenados()->loadCount('revistas');

        return view('panel.temas.index', [
            'temas' => $temas,
            'editando' => $temas->firstWhere('id', (int) $request->query('editar')),
            // Las columnas que se ven en el sitio, contando las que heredan el tema de su revista
            'columnas' => Columnas::porTema(Columnas::todas())->mapWithKeys(fn ($t) => [$t['tema']->id => $t['total']])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        Tema::create($datos + [
            'slug' => Slug::unico(Tema::class, $datos['nombre'], porDefecto: 'tema'),
            'orden' => (Tema::max('orden') ?? 0) + 1,
        ]);

        return redirect()->route('panel.temas.index')->with('status', 'Tema creado.');
    }

    /** El enlace (slug) no cambia al renombrar: puede estar compartido */
    public function update(Request $request, Tema $tema): RedirectResponse
    {
        $tema->update($this->validar($request, $tema));

        return redirect()->route('panel.temas.index')->with('status', 'Tema guardado.');
    }

    /** Sube o baja un puesto y renumera todos */
    public function mover(Request $request, Tema $tema): RedirectResponse
    {
        $paso = $request->validate(['direccion' => 'required|in:subir,bajar'])['direccion'] === 'subir' ? -1 : 1;

        $ids = $this->ordenados()->pluck('id')->all();
        $desde = array_search($tema->id, $ids, true);

        if (isset($ids[$desde + $paso])) {
            [$ids[$desde], $ids[$desde + $paso]] = [$ids[$desde + $paso], $ids[$desde]];

            foreach ($ids as $i => $id) {
                Tema::whereKey($id)->update(['orden' => $i + 1]);
            }
        }

        return redirect()->route('panel.temas.index')->withFragment("tema-{$tema->id}");
    }

    /** Las revistas y columnas del tema no se borran: quedan sin tema */
    public function destroy(Tema $tema): RedirectResponse
    {
        $tema->delete();

        return redirect()->route('panel.temas.index')->with('status', 'Tema borrado.');
    }

    private function ordenados()
    {
        return Tema::orderBy('orden')->orderBy('nombre')->get();
    }

    private function validar(Request $request, ?Tema $tema = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:60', Rule::unique('temas', 'nombre')->ignore($tema?->id)],
            'descripcion' => 'nullable|string|max:255',
        ], ['nombre.unique' => 'Ya existe un tema con ese nombre.']);
    }
}
