<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Support\Columnistas;
use App\Support\ContenidoSeguro;
use App\Support\Imagen;
use App\Support\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Área del columnista (/escribir): escribe, guarda borradores y envía a revisión.
 * Puede escribir de tema libre o para un número al que esté convocado (sin publicar y antes del cierre).
 */
class EscribirController extends Controller
{
    public function index(Request $request): View
    {
        $columnista = $this->columnista($request);

        return view('escribir.index', [
            'columnista' => $columnista,
            'columnas' => $columnista->articulos()->with('revista')->latest('updated_at')->get(),
            'convocatorias' => $columnista->convocatoriasAbiertas()->orderBy('cierre_columnas')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $columnista = $this->columnista($request);
        $revistas = $this->revistasDisponibles($columnista);

        return view('escribir.form', [
            'articulo' => new Articulo(['revista_id' => $revistas->firstWhere('id', (int) $request->query('revista'))?->id]),
            'revistas' => $revistas,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $columnista = $this->columnista($request);

        $articulo = new Articulo();
        $articulo->columnista_id = $columnista->id;
        $articulo->estado = Articulo::BORRADOR;
        $this->llenar($request, $articulo, $this->revistasDisponibles($columnista));

        return $this->despuesDeGuardar($request, $articulo);
    }

    public function show(Articulo $articulo): View
    {
        Gate::authorize('view', $articulo);

        return view('escribir.show', ['articulo' => $articulo->load(['revista', 'columnista'])]);
    }

    public function edit(Request $request, Articulo $articulo): View|RedirectResponse
    {
        if (! Gate::allows('update', $articulo)) {
            Gate::authorize('view', $articulo);

            return redirect()->route('escribir.show', $articulo)->with('status', 'Esta columna ya está en revisión o aprobada: no se puede editar.');
        }

        return view('escribir.form', [
            'articulo' => $articulo,
            'revistas' => $this->revistasDisponibles($this->columnista($request), $articulo),
        ]);
    }

    public function update(Request $request, Articulo $articulo): RedirectResponse
    {
        Gate::authorize('update', $articulo);

        $this->llenar($request, $articulo, $this->revistasDisponibles($this->columnista($request), $articulo));

        return $this->despuesDeGuardar($request, $articulo);
    }

    public function enviar(Articulo $articulo): RedirectResponse
    {
        Gate::authorize('update', $articulo);

        $this->enviarARevision($articulo);

        return redirect()->route('escribir.index')->with('status', "Enviaste «{$articulo->titulo}» a revisión. Te avisaremos por correo.");
    }

    public function destroy(Articulo $articulo): RedirectResponse
    {
        Gate::authorize('delete', $articulo);

        $articulo->delete();
        Storage::disk('public')->delete(array_values(array_filter([$articulo->imagen, $articulo->imagen_desktop])));

        return redirect()->route('escribir.index')->with('status', 'Borrador eliminado.');
    }

    public function perfil(Request $request): View
    {
        return view('escribir.perfil', ['columnista' => $this->columnista($request)]);
    }

    public function actualizarPerfil(Request $request): RedirectResponse
    {
        $columnista = $this->columnista($request);

        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'foto' => 'nullable|image|max:2048',
        ], [
            'nombre.required' => 'Escribe tu nombre como quieres que aparezca en tus columnas.',
            'foto.image' => 'La foto debe ser una imagen (JPG o PNG).',
            'foto.max' => 'La foto no puede pesar más de 2 MB.',
        ]);

        $columnista->nombre = $data['nombre'];
        $columnista->bio = $data['bio'] ?? null;

        $fotoAnterior = null;
        if ($request->hasFile('foto')) {
            $fotoAnterior = $columnista->foto;
            $columnista->foto = $request->file('foto')->store('columnistas', 'public');
        }

        $columnista->save();
        Columnistas::borrarFoto($fotoAnterior);
        $request->user()->update(['name' => $data['nombre']]);

        return redirect()->route('escribir.perfil')->with('status', 'Perfil actualizado.');
    }

    // ------------------------------------------------------------------

    private function columnista(Request $request): Columnista
    {
        return $request->user()->columnista;
    }

    /**
     * Números a los que puede escribir: convocatorias abiertas. Al editar, también el número que la
     * columna ya tiene (si se la devolvieron después del cierre, puede corregirla sin perderlo).
     */
    private function revistasDisponibles(Columnista $columnista, ?Articulo $articulo = null): Collection
    {
        $revistas = $columnista->convocatoriasAbiertas()->orderBy('cierre_columnas')->get();

        if ($articulo?->revista && ! $revistas->contains('id', $articulo->revista_id)) {
            $revistas->push($articulo->revista);
        }

        return $revistas;
    }

    private function llenar(Request $request, Articulo $articulo, Collection $revistas): void
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:255', Rule::unique('articulos', 'titulo')->ignore($articulo->id)],
            'contenido' => 'nullable|string|max:60000', // el mismo tope del panel: más no cabe en la base
            'revista_id' => ['nullable', 'integer', Rule::in($revistas->pluck('id')->all())],
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:20480', // se guarda convertida a WebP
        ], [
            'titulo.required' => 'Ponle un título a tu columna.',
            'titulo.unique' => 'Ya hay una columna con ese título. Prueba con otro.',
            'revista_id.in' => 'No estás convocado a ese número o la convocatoria ya cerró.',
            'imagen.image' => 'La portada debe ser una imagen (JPG, PNG, GIF o WebP).',
            'imagen.mimes' => 'La portada debe ser una imagen (JPG, PNG, GIF o WebP).',
            'imagen.max' => 'La portada no puede pesar más de 20 MB.',
        ]);

        // Igual que en el panel: sin cambios, el enlace y el texto quedan como estaban
        if (! $articulo->exists || trim((string) $articulo->titulo) !== $data['titulo']) {
            $articulo->slug = Articulo::slugUnico($data['titulo'], $articulo->id);
        }
        if (! $articulo->exists || ! ContenidoSeguro::esIgual($data['contenido'] ?? '', $articulo->contenido)) {
            $articulo->contenido = ContenidoSeguro::limpiar($data['contenido'] ?? '');
        }

        $articulo->titulo = $data['titulo'];
        $articulo->revista_id = $data['revista_id'] ?? null;

        // La portada que elige reemplaza a las anteriores, también la de pantalla grande que haya puesto el equipo
        $reemplazadas = [];
        if ($request->hasFile('imagen')) {
            $webp = Imagen::aWebp($request->file('imagen')->getRealPath())
                ?? throw ValidationException::withMessages(['imagen' => 'No pudimos procesar esa imagen. Prueba con otra o con una de menor tamaño.']);

            $reemplazadas = array_values(array_filter([$articulo->imagen, $articulo->imagen_desktop]));
            $articulo->imagen = 'columnas/' . Str::random(40) . '.webp';
            Storage::disk('public')->put($articulo->imagen, $webp);
            $articulo->imagen_desktop = null;
        }

        $articulo->save();
        Storage::disk('public')->delete($reemplazadas);
    }

    private function despuesDeGuardar(Request $request, Articulo $articulo): RedirectResponse
    {
        if ($request->input('accion') === 'enviar') {
            $this->enviarARevision($articulo);

            return redirect()->route('escribir.index')->with('status', "Enviaste «{$articulo->titulo}» a revisión. Te avisaremos por correo.");
        }

        return redirect()->route('escribir.edit', $articulo)->with('status', 'Borrador guardado.');
    }

    private function enviarARevision(Articulo $articulo): void
    {
        $faltan = [];
        if (trim(html_entity_decode(strip_tags((string) $articulo->contenido))) === '') {
            $faltan['contenido'] = 'La columna está vacía: escribe el texto antes de enviarla.';
        }
        if (! $articulo->foto()) {
            $faltan['imagen'] = 'Elige una imagen de portada antes de enviar la columna.';
        }
        if ($faltan) {
            throw ValidationException::withMessages($faltan)->redirectTo(route('escribir.edit', $articulo));
        }

        $reenvio = $articulo->estado === Articulo::DEVUELTA;

        $articulo->forceFill(['estado' => Articulo::ENVIADA, 'enviada_at' => now()])->save();
        $articulo->load(['revista', 'columnista']);

        Telegram::enviar(
            ($reenvio ? '🔁 <b>Columna corregida, de vuelta a revisión</b>' : '📝 <b>Columna nueva para revisar</b>') . "\n"
            . '«' . e($articulo->titulo) . '»' . "\n"
            . 'Por: ' . e($articulo->columnista->nombre) . "\n"
            . 'Para: ' . e($articulo->revista->titulo ?? 'Tema libre') . "\n"
            . "\nRevísala en " . route('panel.columnas.index'),
            'escribir'
        );
    }
}
