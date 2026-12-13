<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\Concerns\GuardaPublicaciones;
use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\Revista;
use App\Models\Tema;
use App\Notifications\ColumnaAprobada;
use App\Notifications\ColumnaDevuelta;
use App\Notifications\CorreoColumnista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Columnas de la revista: listado, carga por el equipo y revisión de lo que envían los columnistas */
class ColumnaController extends Controller
{
    use GuardaPublicaciones;

    private const IMAGENES = ['imagen', 'imagen_desktop'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $estado = $request->query('estado');
        $estado = in_array($estado, Articulo::ESTADOS, true) ? $estado : null;
        $revista = (string) $request->query('revista_id');
        $columnista = (int) $request->query('columnista_id');

        $columnas = Articulo::with(['revista', 'columnista', 'coautores'])
            // Sin filtro no salen los borradores: son del columnista hasta que los envía
            ->when($estado, fn ($consulta) => $consulta->where('estado', $estado), fn ($consulta) => $consulta->where('estado', '!=', Articulo::BORRADOR))
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('contenido', 'like', "%{$q}%")
                ->orWhereHas('columnista', fn ($c) => $c->where('nombre', 'like', "%{$q}%"))
                ->orWhereHas('coautores', fn ($c) => $c->where('nombre', 'like', "%{$q}%"))))
            ->when($revista !== '', fn ($consulta) => $revista === 'libre'
                ? $consulta->whereNull('revista_id')
                : $consulta->where('revista_id', (int) $revista))
            ->when($columnista, fn ($consulta) => $consulta->firmadasPor($columnista))
            ->orderByRaw('CASE WHEN estado = ? THEN 0 ELSE 1 END', [Articulo::ENVIADA])
            ->latest()->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.columnas.index', [
            'columnas' => $columnas,
            'porRevisar' => Articulo::where('estado', Articulo::ENVIADA)->count(),
            'revistas' => ['libre' => 'Tema libre (sin revista)'] + Revista::opciones(),
            'columnistas' => $this->columnistas(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Articulo);
    }

    public function store(Request $request): RedirectResponse
    {
        $articulo = new Articulo;
        // Lo que sube el equipo queda aprobado de inmediato
        $articulo->estado = Articulo::APROBADA;
        $articulo->aprobada_at = now();

        $this->guardar($articulo, $this->validar($request), 'contenido', self::IMAGENES, 'columnas', 'columna');

        return redirect()->route('panel.columnas.index')->with('status', 'Columna creada.');
    }

    /** Pantalla de revisión: se lee como en el sitio y se aprueba o devuelve */
    public function show(Articulo $articulo): View
    {
        return view('panel.columnas.show', ['articulo' => $articulo->load(['revista.tema', 'columnista.user', 'tema'])]);
    }

    public function edit(Articulo $articulo): View
    {
        return $this->formulario($articulo);
    }

    public function update(Request $request, Articulo $articulo): RedirectResponse
    {
        $this->guardar($articulo, $this->validar($request, $articulo), 'contenido', self::IMAGENES, 'columnas', 'columna');

        return redirect()->route('panel.columnas.index')->with('status', 'Columna guardada.');
    }

    public function destroy(Articulo $articulo): RedirectResponse
    {
        $articulo->delete();
        $this->borrarArchivos([$articulo->imagen, $articulo->imagen_desktop]);

        return redirect()->route('panel.columnas.index')->with('status', 'Columna borrada.');
    }

    /** Aprueba una columna enviada (o devuelta) y avisa por correo si tiene cuenta */
    public function aprobar(Request $request, Articulo $articulo): RedirectResponse
    {
        $datos = $request->validate(['nota_editor' => 'nullable|string|max:2000']);

        if (! $articulo->sePuedeAprobar()) {
            return $this->yaNoCorresponde($articulo);
        }

        $articulo->forceFill([
            'estado' => Articulo::APROBADA,
            'aprobada_at' => now(),
            'nota_editor' => $datos['nota_editor'] ?? null,
        ])->save();

        $aviso = $this->avisar($articulo, new ColumnaAprobada($articulo));
        $cuando = $articulo->estaPublicada() ? 'Ya está publicada.' : 'Se publicará con su número.';

        return redirect()->route('panel.columnas.index')->with('status', "Aprobaste «{$articulo->titulo}». {$cuando} {$aviso}");
    }

    /** Devuelve la columna con comentarios: vuelve a quedar editable para su autor */
    public function devolver(Request $request, Articulo $articulo): RedirectResponse
    {
        $datos = $request->validate(
            ['nota_editor' => 'required|string|max:2000'],
            ['nota_editor.required' => 'Escribe qué debe revisar.']
        );

        if (! $articulo->sePuedeDevolver()) {
            return $this->yaNoCorresponde($articulo);
        }

        $articulo->forceFill([
            'estado' => Articulo::DEVUELTA,
            'aprobada_at' => null,
            'nota_editor' => $datos['nota_editor'],
        ])->save();

        $aviso = $this->avisar($articulo, new ColumnaDevuelta($articulo));

        return redirect()->route('panel.columnas.index')->with('status', "Devolviste «{$articulo->titulo}» con tus comentarios. {$aviso}");
    }

    /** Envía el correo al columnista y cuenta qué pasó, para el aviso del panel */
    private function avisar(Articulo $articulo, CorreoColumnista $correo): string
    {
        $articulo->load(['revista', 'columnista.user']);
        $usuario = $articulo->columnista?->user;

        if (! $usuario) {
            return 'No se envió correo: su firma no tiene cuenta.';
        }

        // La decisión ya quedó guardada y no se puede repetir: si el correo falla, hay que decirlo
        try {
            $usuario->notify($correo);
        } catch (\Throwable $e) {
            report($e);

            return "Pero el correo no salió: avísale directamente a {$usuario->email}.";
        }

        return 'Le avisamos por correo.';
    }

    /** Doble envío o pantalla vieja: no se repite la decisión ni el correo */
    private function yaNoCorresponde(Articulo $articulo): RedirectResponse
    {
        return redirect()->route('panel.columnas.show', $articulo)->with('status', 'No se cambió nada: el estado de esta columna ya no permite esa acción.');
    }

    private function formulario(Articulo $articulo): View
    {
        return view('panel.columnas.form', [
            'articulo' => $articulo,
            'revistas' => Revista::opciones(),
            'columnistas' => $this->columnistas(),
            'temas' => Tema::orderBy('orden')->orderBy('nombre')->pluck('nombre', 'id')->all(),
        ]);
    }

    /** id => nombre */
    private function columnistas(): array
    {
        return Columnista::orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    private function validar(Request $request, ?Articulo $articulo = null): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:255', Rule::unique('articulos', 'titulo')->ignore($articulo?->id)],
            'columnista_id' => 'required|exists:columnistas,id',
            'revista_id' => 'nullable|exists:revistas,id',
            'tema_id' => 'nullable|exists:temas,id',
            'resumen' => 'nullable|string|max:5000',
            'contenido' => 'required|string|max:60000',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'imagen_desktop' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'video_youtube' => 'nullable|string|max:255',
        ], ['titulo.unique' => 'Ya hay una columna con ese título.']);
    }
}
