<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Columnista;
use App\Models\Revista;
use App\Notifications\ConvocatoriaRevista;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class RevistaApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Revista::withCount(['articulos', 'convocados'])->with('convocados:id');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('titulo', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        $perPage = $request->get('per_page', 15);
        $revistas = $query->latest()->paginate($perPage);

        return response()->json($revistas);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo'             => 'required|string|max:255|unique:revistas',
            'fecha_publicacion'  => 'required|date',
            'descripcion'        => 'nullable|string',
            'portada'            => 'nullable|image|max:4096',
            'publicada'          => 'sometimes|boolean',
            'cierre_columnas'    => 'nullable|date',
            'convocados'         => 'sometimes|array',
            'convocados.*'       => 'integer|exists:columnistas,id',
        ]);
        unset($validated['convocados']);

        $revista = new Revista($validated);
        $revista->slug = Str::slug($validated['titulo']);

        if ($request->hasFile('portada')) {
            $revista->portada = $request->file('portada')->store('portadas', 'public');
        }

        $revista->save();
        $this->sincronizarConvocados($request, $revista);
        $revista->loadCount(['articulos', 'convocados'])->load('convocados:id');

        return response()->json(['message' => 'Revista creada exitosamente', 'data' => $revista], 201);
    }

    public function show(Revista $revista)
    {
        $revista->loadCount(['articulos', 'convocados'])->load('convocados:id');
        return response()->json($revista);
    }

    public function update(Request $request, Revista $revista)
    {
        $validated = $request->validate([
            'titulo'             => 'required|string|max:255|unique:revistas,titulo,' . $revista->id,
            'fecha_publicacion'  => 'required|date',
            'descripcion'        => 'nullable|string',
            'portada'            => 'nullable|image|max:4096',
            'publicada'          => 'sometimes|boolean',
            'cierre_columnas'    => 'nullable|date',
            'convocados'         => 'sometimes|array',
            'convocados.*'       => 'integer|exists:columnistas,id',
        ]);
        unset($validated['convocados']);

        $revista->fill($validated);
        $revista->slug = Str::slug($validated['titulo']);

        if ($request->hasFile('portada')) {
            if ($revista->portada) {
                Storage::disk('public')->delete($revista->portada);
            }
            $revista->portada = $request->file('portada')->store('portadas', 'public');
        }

        $revista->save();
        $this->sincronizarConvocados($request, $revista);
        $revista->loadCount(['articulos', 'convocados'])->load('convocados:id');

        return response()->json(['message' => 'Revista actualizada exitosamente', 'data' => $revista]);
    }

    public function destroy(Revista $revista)
    {
        if ($revista->portada) {
            Storage::disk('public')->delete($revista->portada);
        }
        $revista->delete();

        return response()->json(['message' => 'Revista eliminada exitosamente']);
    }

    /**
     * Columnistas habilitados para escribir en este número. Solo se toca si el formulario lo envía
     * (convocados_enviado=1, para poder dejar la lista vacía). A los recién agregados con cuenta se
     * les avisa por correo mientras la convocatoria esté abierta.
     */
    private function sincronizarConvocados(Request $request, Revista $revista): void
    {
        if (! $request->boolean('convocados_enviado')) {
            return;
        }

        $cambios = $revista->convocados()->sync($request->input('convocados', []));

        if (empty($cambios['attached']) || $revista->publicada) {
            return;
        }

        if ($revista->cierre_columnas && $revista->cierre_columnas->lt(today())) {
            return;
        }

        Columnista::with('user')->whereIn('id', $cambios['attached'])->get()
            ->each(fn (Columnista $c) => $c->user?->notify(new ConvocatoriaRevista($revista)));
    }
}
