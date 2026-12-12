<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Columnista;
use App\Models\Revista;
use App\Notifications\ConvocatoriaRevista;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RevistaApiController extends Controller
{
    private const PDF_MAXIMO_MB = 40;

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
        $validated = $this->validar($request);

        $revista = new Revista($validated);
        $revista->slug = Str::slug($validated['titulo']);

        if ($request->hasFile('portada')) {
            $revista->portada = $request->file('portada')->store('portadas', 'public');
        }

        $this->guardarPdf($request, $revista);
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
        $validated = $this->validar($request, $revista);

        $revista->fill($validated);
        if ($revista->isDirty('titulo')) { // sin cambio de título, el enlace se mantiene
            $revista->slug = Str::slug($validated['titulo']);
        }

        if ($request->hasFile('portada')) {
            if ($revista->portada) {
                Storage::disk('public')->delete($revista->portada);
            }
            $revista->portada = $request->file('portada')->store('portadas', 'public');
        }

        $this->guardarPdf($request, $revista);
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

    /** PDF que ya están en el servidor (para elegir uno) y cuánto permite subir el hosting */
    public function pdfs()
    {
        $archivos = collect(Storage::disk('public')->files('Ediciones'))
            ->map(fn ($ruta) => basename($ruta))
            ->filter(fn ($nombre) => Str::endsWith(Str::lower($nombre), '.pdf'))
            ->values();

        return response()->json(['archivos' => $archivos, 'maximo_mb' => $this->maximoMb()]);
    }

    private function maximoMb(): int
    {
        return (int) min(self::PDF_MAXIMO_MB, UploadedFile::getMaxFilesize() / 1024 / 1024);
    }

    private function validar(Request $request, ?Revista $revista = null): array
    {
        $datos = $request->validate([
            'titulo'             => ['required', 'string', 'max:255', Rule::unique('revistas', 'titulo')->ignore($revista?->id)],
            'numero'             => ['nullable', 'integer', 'min:1', 'max:9999', Rule::unique('revistas', 'numero')->ignore($revista?->id)],
            'edicion'            => 'nullable|string|max:40',
            'tema_id'            => 'nullable|exists:temas,id',
            'fecha_publicacion'  => 'required|date',
            'descripcion'        => 'nullable|string',
            'portada'            => 'nullable|image|max:4096',
            'pdf'                => ['nullable', 'string', 'max:255', function ($campo, $valor, $falla) {
                if ($valor !== basename($valor) || ! Storage::disk('public')->exists("Ediciones/{$valor}")) {
                    $falla('Ese PDF ya no está en el servidor.');
                }
            }],
            'pdf_archivo'        => 'nullable|file|mimes:pdf|max:' . self::PDF_MAXIMO_MB * 1024,
            'publicada'          => 'sometimes|boolean',
            'cierre_columnas'    => 'nullable|date',
            'convocados'         => 'sometimes|array',
            'convocados.*'       => 'integer|exists:columnistas,id',
        ], [
            'numero.unique' => 'Ya hay una revista con ese número.',
            'pdf_archivo.uploaded' => "El PDF no se pudo subir: el servidor acepta hasta {$this->maximoMb()} MB. Súbelo a Ediciones/ por cPanel y elígelo en la lista.",
            'pdf_archivo.mimes' => 'El archivo tiene que ser un PDF.',
        ]);
        unset($datos['convocados'], $datos['pdf_archivo']);

        return $datos;
    }

    /** Guarda el PDF en Ediciones/ con su nombre legible. Los anteriores no se borran: pueden estar enlazados. */
    private function guardarPdf(Request $request, Revista $revista): void
    {
        if (! $archivo = $request->file('pdf_archivo')) {
            return;
        }

        $base = Str::slug(pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME), '_') ?: 'revista';
        for ($nombre = "{$base}.pdf", $i = 2; Storage::disk('public')->exists("Ediciones/{$nombre}"); $i++) {
            $nombre = "{$base}_{$i}.pdf";
        }

        $archivo->storeAs('Ediciones', $nombre, 'public');
        $revista->pdf = $nombre;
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
