<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\Concerns\GuardaPublicaciones;
use App\Models\CableATierra;
use App\Models\Tema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CableATierraController extends Controller
{
    use GuardaPublicaciones;

    private const IMAGENES = ['imagen', 'imagen_desktop'];

    public const MAX_AUTORES = 10;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $estado = $request->query('estado');

        $cables = CableATierra::with('tema')
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('autor', 'like', "%{$q}%")
                ->orWhere('resumen', 'like', "%{$q}%")
                ->orWhere('contenido', 'like', "%{$q}%")))
            ->when(in_array($estado, ['publicada', 'sin_publicar'], true), fn ($consulta) => $consulta->where('publicado', $estado === 'publicada'))
            ->latest('fecha_publicacion')->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.cable-a-tierra.index', compact('cables'));
    }

    public function create(): View
    {
        return $this->formulario(new CableATierra(['fecha_publicacion' => now('America/Santiago')->toDateString(), 'publicado' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $cable = new CableATierra;
        $this->guardarCable($cable, $request);

        return redirect()->route('panel.cable-a-tierra.index')->with('status', $cable->publicado ? 'Columna creada. Ya está publicada.' : 'Columna creada, sin publicar.');
    }

    /** Vista previa: cómo queda lo guardado, con sus imágenes, aunque no esté publicado */
    public function show(CableATierra $cable): View
    {
        return view('panel.cable-a-tierra.show', compact('cable'));
    }

    public function edit(CableATierra $cable): View
    {
        return $this->formulario($cable);
    }

    public function update(Request $request, CableATierra $cable): RedirectResponse
    {
        $this->guardarCable($cable, $request);

        return redirect()->route('panel.cable-a-tierra.index')->with('status', 'Columna guardada.');
    }

    public function destroy(CableATierra $cable): RedirectResponse
    {
        $cable->delete();
        $this->borrarArchivos([$cable->imagen, $cable->imagen_desktop, ...$this->fotos($cable)]);

        return redirect()->route('panel.cable-a-tierra.index')->with('status', 'Columna borrada.');
    }

    /** Imagen para dentro del texto: galeria.js las sube de a una, antes de enviar el formulario */
    public function subirImagen(Request $request): JsonResponse
    {
        $request->validate(['imagen' => 'required|image|mimes:jpeg,jpg,png,gif|max:5120']);

        return response()->json(['url' => asset('storage/' . $request->file('imagen')->store('cable-a-tierra/contenido', 'public'))], 201);
    }

    private function formulario(CableATierra $cable): View
    {
        // Las más antiguas pueden tener solo el nombre suelto. Una nueva parte con una fila para llenar
        $autores = $cable->autores ?: ($cable->autor || ! $cable->exists ? [['nombre' => $cable->autor]] : []);

        return view('panel.cable-a-tierra.form', [
            'cable' => $cable,
            'autores' => $autores,
            'temas' => Tema::orderBy('orden')->orderBy('nombre')->pluck('nombre', 'id')->all(),
        ]);
    }

    private function guardarCable(CableATierra $cable, Request $request): void
    {
        $datos = $this->validar($request);
        $datos['publicado'] = $request->boolean('publicado');

        $antes = $this->fotos($cable);
        $datos['autores'] = $this->autores($datos['autores'] ?? [], $antes) ?: null;

        // `autor` son los nombres unidos, para buscar y listar. Cabe en 255 caracteres
        $datos['autor'] = Str::limit(Arr::join(array_column($datos['autores'] ?? [], 'nombre'), ', ', ' y '), 250, '…') ?: null;

        $this->guardar($cable, $datos, 'contenido', self::IMAGENES, 'cable-a-tierra', 'cable-a-tierra');

        $this->borrarArchivos(array_diff($antes, $this->fotos($cable)));
    }

    /**
     * [{nombre, oficio, foto}] para guardar, subiendo las fotos nuevas. Solo se conserva una foto que ya era
     * de esta columna.
     */
    private function autores(array $filas, array $fotosPropias): array
    {
        return array_values(array_map(fn ($fila) => [
            'nombre' => $fila['nombre'],
            'oficio' => $fila['oficio'] ?? null,
            'foto' => match (true) {
                isset($fila['foto_file']) => $fila['foto_file']->store('cable-a-tierra/autores', 'public'),
                ! empty($fila['quitar_foto']) => null,
                in_array($fila['foto'] ?? null, $fotosPropias, true) => $fila['foto'],
                default => null,
            },
        ], $filas));
    }

    private function fotos(CableATierra $cable): array
    {
        return array_values(array_filter(array_column($cable->autores ?? [], 'foto')));
    }

    private function validar(Request $request): array
    {
        // Las filas de autor que quedaron en blanco no cuentan. Se conserva su número, que es el de sus fotos
        if (is_array($request->input('autores'))) {
            $request->merge(['autores' => array_filter($request->input('autores'), fn ($fila) => ! is_array($fila) || array_filter($fila))]);
        }

        return $request->validate([
            'titulo' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'autores' => 'nullable|array|max:' . self::MAX_AUTORES,
            'autores.*' => 'array',
            'autores.*.nombre' => 'required|string|max:255',
            'autores.*.oficio' => 'nullable|string|max:255',
            'autores.*.foto' => 'nullable|string|max:255',
            'autores.*.foto_file' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'autores.*.quitar_foto' => 'nullable|boolean',
            'resumen' => 'required|string|max:5000',
            'contenido' => 'required|string|max:60000',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'imagen_desktop' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'video_youtube' => 'nullable|string|max:255',
            'tema_id' => 'nullable|exists:temas,id',
            'fecha_publicacion' => 'required|date',
            'publicado' => 'nullable|boolean',
        ]);
    }
}
