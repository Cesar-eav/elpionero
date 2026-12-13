<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\Columnista;
use App\Support\Columnistas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Firmas de la revista: ficha, foto y cuenta para escribir */
class ColumnistaController extends Controller
{
    /** Carpetas del disco público con fotos que se pueden volver a elegir */
    private const CARPETAS = ['columnistas', 'columnistas/imagenes_autores'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $columnistas = Columnista::with('user')
            // `articulos_count` son las del listado de columnas; `todas_count` suma los borradores: si hay, no se borra
            ->withCount([
                'articulos' => fn ($consulta) => $consulta->where('estado', '!=', Articulo::BORRADOR),
                'articulos as todas_count',
            ])
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('nombre', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->latest()->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.columnistas.index', compact('columnistas'));
    }

    /** Ficha con sus columnas */
    public function show(Columnista $columnista): View
    {
        return view('panel.columnistas.show', [
            'columnista' => $columnista->load('user'),
            'columnas' => $columnista->articulos()->with('revista')->where('estado', '!=', Articulo::BORRADOR)->latest()->latest('id')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Columnista);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guardar($request, new Columnista);

        return redirect()->route('panel.columnistas.index')->with('status', 'Columnista creado.');
    }

    public function edit(Columnista $columnista): View
    {
        return $this->formulario($columnista);
    }

    public function update(Request $request, Columnista $columnista): RedirectResponse
    {
        $this->guardar($request, $columnista);

        return redirect()->route('panel.columnistas.index')->with('status', 'Columnista guardado.');
    }

    /** La base borra en cascada: con columnas (también borradores) no se permite */
    public function destroy(Columnista $columnista): RedirectResponse
    {
        if ($columnista->articulos()->exists()) {
            return redirect()->route('panel.columnistas.show', $columnista)
                ->with('status', 'No se borró: tiene columnas y se perderían con su ficha.');
        }

        $columnista->delete();
        $this->borrarSiSobra($columnista->foto);

        return redirect()->route('panel.columnistas.index')->with('status', 'Columnista borrado.');
    }

    /** Crea la cuenta (si no tiene) y le manda por correo el enlace para entrar. También sirve para reenviar. */
    public function invitar(Columnista $columnista): RedirectResponse
    {
        try {
            $user = Columnistas::invitar($columnista);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->with('status', "El correo a {$columnista->email} no salió. Vuelve a intentarlo más tarde.");
        }

        return back()->with('status', "Invitación enviada a {$user->email}.");
    }

    private function formulario(Columnista $columnista): View
    {
        return view('panel.columnistas.form', [
            'columnista' => $columnista,
            'fotos' => $this->fotos($columnista),
        ]);
    }

    /** Fotos que ya están en el servidor, con la actual primero */
    private function fotos(Columnista $columnista): array
    {
        return collect(self::CARPETAS)
            ->flatMap(fn ($carpeta) => Storage::disk('public')->files($carpeta))
            ->filter(fn ($ruta) => preg_match('/\.(jpe?g|png|gif|webp)$/i', $ruta))
            ->prepend($columnista->foto)
            ->filter()->unique()->values()->all();
    }

    private function guardar(Request $request, Columnista $columnista): void
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'bio' => 'nullable|string|max:5000',
            'foto' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:2048',
            'foto_existente' => ['nullable', 'string', Rule::in($this->fotos($columnista))],
            'participa_proximo_numero' => 'sometimes|boolean',
        ]);

        $anterior = $columnista->foto;

        // Un archivo nuevo (o el recorte, que llega como archivo) manda sobre la foto elegida
        if ($archivo = $request->file('foto')) {
            $columnista->foto = $archivo->store('columnistas', 'public');
        } elseif (! empty($datos['foto_existente'])) {
            $columnista->foto = $datos['foto_existente'];
        }
        unset($datos['foto'], $datos['foto_existente']);

        $columnista->fill($datos)->save();

        // Solo al subir una nueva se borra la anterior: elegir otra del servidor la deja disponible
        if ($request->hasFile('foto')) {
            $this->borrarSiSobra($anterior);
        }
    }

    /** Las fotos se pueden compartir entre fichas: solo se borra la que ya nadie usa */
    private function borrarSiSobra(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'columnistas/') && ! Columnista::where('foto', $ruta)->exists()) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
