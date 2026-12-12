<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Notifications\ColumnaAprobada;
use App\Notifications\ColumnaDevuelta;
use App\Support\ContenidoSeguro;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArticuloApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Articulo::with(['revista', 'columnista']);

        // Filtros opcionales
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('titulo', 'like', "%{$search}%")
                  ->orWhere('contenido', 'like', "%{$search}%")
                  ->orWhereHas('columnista', function($q) use ($search) {
                      $q->where('nombre', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('revista_id')) {
            $request->revista_id === 'libre'
                ? $query->whereNull('revista_id')
                : $query->where('revista_id', $request->revista_id);
        }

        if ($request->filled('columnista_id')) {
            $query->where('columnista_id', $request->columnista_id);
        }

        // Por defecto el panel no muestra borradores: son del columnista hasta que los envía
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        } else {
            $query->where('estado', '!=', Articulo::BORRADOR);
        }

        // Paginación
        $perPage = $request->get('per_page', 15);
        $articulos = $query->orderByRaw("CASE WHEN estado = 'enviada' THEN 0 ELSE 1 END")->latest()->paginate($perPage);

        $respuesta = $articulos->toArray();
        $respuesta['por_revisar'] = Articulo::where('estado', Articulo::ENVIADA)->count();

        return response()->json($respuesta);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validar($request);

        $articulo = new Articulo($validated);
        $articulo->contenido = ContenidoSeguro::limpiar($validated['contenido']);
        $articulo->slug = Articulo::slugUnico($validated['titulo']);
        // Lo que sube el equipo queda aprobado de inmediato
        $articulo->estado = Articulo::APROBADA;
        $articulo->aprobada_at = now();
        $articulo->save();

        // Cargar las relaciones para la respuesta
        $articulo->load(['revista', 'columnista']);

        return response()->json([
            'message' => 'Artículo creado exitosamente',
            'data' => $articulo
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Articulo $articulo)
    {
        $articulo->load(['revista', 'columnista']);
        return response()->json($articulo);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Articulo $articulo)
    {
        $validated = $this->validar($request, $articulo);

        $articulo->fill($validated);
        $articulo->contenido = ContenidoSeguro::limpiar($validated['contenido']);
        if ($articulo->isDirty('titulo')) { // sin cambio de título, el enlace se mantiene
            $articulo->slug = Articulo::slugUnico($validated['titulo'], $articulo->id);
        }
        $articulo->save();

        // Cargar las relaciones para la respuesta
        $articulo->load(['revista', 'columnista']);

        return response()->json([
            'message' => 'Artículo actualizado exitosamente',
            'data' => $articulo
        ]);
    }

    /** Aprueba una columna enviada (o devuelta). Avisa por correo al columnista si tiene cuenta. */
    public function aprobar(Request $request, Articulo $articulo)
    {
        $data = $request->validate(['nota_editor' => 'nullable|string|max:2000']);

        $articulo->forceFill([
            'estado' => Articulo::APROBADA,
            'aprobada_at' => now(),
            'nota_editor' => $data['nota_editor'] ?? null,
        ])->save();

        $articulo->load(['revista', 'columnista.user']);
        $articulo->columnista?->user?->notify(new ColumnaAprobada($articulo));

        return response()->json(['message' => 'Columna aprobada', 'data' => $articulo]);
    }

    /** Devuelve la columna al columnista con comentarios: vuelve a quedar editable */
    public function devolver(Request $request, Articulo $articulo)
    {
        $data = $request->validate(
            ['nota_editor' => 'required|string|max:2000'],
            ['nota_editor.required' => 'Escribe qué debe revisar.']
        );

        $articulo->forceFill([
            'estado' => Articulo::DEVUELTA,
            'aprobada_at' => null,
            'nota_editor' => $data['nota_editor'],
        ])->save();

        $articulo->load(['revista', 'columnista.user']);
        $articulo->columnista?->user?->notify(new ColumnaDevuelta($articulo));

        return response()->json(['message' => 'Columna devuelta al columnista', 'data' => $articulo]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Articulo $articulo)
    {
        $articulo->delete();

        return response()->json([
            'message' => 'Artículo eliminado exitosamente'
        ]);
    }

    private function validar(Request $request, ?Articulo $articulo = null): array
    {
        if ($request->input('revista_id') === '') {
            $request->merge(['revista_id' => null]);
        }

        return $request->validate([
            'revista_id' => 'nullable|exists:revistas,id',
            'titulo' => ['required', 'string', 'max:255', Rule::unique('articulos', 'titulo')->ignore($articulo?->id)],
            'contenido' => 'required|string',
            'columnista_id' => 'required|exists:columnistas,id',
            'tema_id' => 'nullable|exists:temas,id',
        ]);
    }
}
