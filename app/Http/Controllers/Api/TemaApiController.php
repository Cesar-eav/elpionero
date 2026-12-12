<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tema;
use App\Support\Columnas;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Temas del sitio (/temas). Se asignan en revistas, columnas y Cable a Tierra. */
class TemaApiController extends Controller
{
    public function index()
    {
        // `columnas`: las que se ven en el sitio, contando las que heredan el tema de su revista
        $totales = Columnas::porTema(Columnas::todas())->mapWithKeys(fn ($t) => [$t['tema']->id => $t['total']]);

        return response()->json(
            Tema::withCount('revistas')->orderBy('orden')->orderBy('nombre')->get()
                ->map(fn (Tema $t) => $t->toArray() + ['columnas' => $totales[$t->id] ?? 0])
        );
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $tema = Tema::create($datos + ['slug' => $this->slugLibre($datos['nombre']), 'orden' => (Tema::max('orden') ?? 0) + 1]);

        return response()->json(['message' => 'Tema creado', 'data' => $tema], 201);
    }

    /** El enlace (slug) no cambia al renombrar: puede estar compartido */
    public function update(Request $request, Tema $tema)
    {
        $tema->update($this->validar($request, $tema));

        return response()->json(['message' => 'Tema actualizado', 'data' => $tema]);
    }

    public function ordenar(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer|distinct|exists:temas,id'])['ids'];

        foreach ($ids as $i => $id) {
            Tema::whereKey($id)->update(['orden' => $i + 1]);
        }

        return response()->json(['message' => 'Orden guardado']);
    }

    /** Las revistas y columnas del tema no se borran: quedan sin tema */
    public function destroy(Tema $tema)
    {
        $tema->delete();

        return response()->json(['message' => 'Tema eliminado']);
    }

    private function validar(Request $request, ?Tema $tema = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:60', Rule::unique('temas', 'nombre')->ignore($tema?->id)],
            'descripcion' => 'nullable|string|max:255',
        ], ['nombre.unique' => 'Ya existe un tema con ese nombre.']);
    }

    private function slugLibre(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'tema';
        for ($slug = $base, $i = 2; Tema::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
