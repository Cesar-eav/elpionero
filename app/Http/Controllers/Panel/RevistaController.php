<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\Revista;
use App\Models\Tema;
use App\Notifications\ConvocatoriaRevista;
use App\Support\ContenidoSeguro;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Números de la revista: portada, PDF, publicación y convocatoria a columnistas */
class RevistaController extends Controller
{
    private const PDF_MAXIMO_MB = 40;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $revistas = Revista::query()
            // `articulos_count` son las que muestra el listado de columnas; `todas_count` suma los borradores: si hay, no se borra
            ->withCount([
                'articulos' => fn ($consulta) => $consulta->where('estado', '!=', Articulo::BORRADOR),
                'articulos as todas_count',
                'editorial',
                'convocados',
            ])
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('descripcion', 'like', "%{$q}%")))
            ->latest('fecha_publicacion')->latest('id')
            ->paginate(15)->withQueryString();

        return view('panel.revistas.index', compact('revistas'));
    }

    public function create(): View
    {
        // Sin publicar: así se puede convocar, y el número sale cuando está listo
        // Se propone el número que sigue (los especiales no cuentan: no tienen número)
        $ultima = Revista::whereNotNull('numero')->orderByDesc('numero')->first();

        return $this->formulario(new Revista(['publicada' => false, 'numero' => ($ultima?->numero ?? 0) + 1]), $ultima);
    }

    public function store(Request $request): RedirectResponse
    {
        $aviso = $this->guardar($request, new Revista);

        return redirect()->route('panel.revistas.index')->with('status', trim("Revista creada. {$aviso}"));
    }

    public function edit(Revista $revista): View
    {
        return $this->formulario($revista);
    }

    public function update(Request $request, Revista $revista): RedirectResponse
    {
        $aviso = $this->guardar($request, $revista);

        return redirect()->route('panel.revistas.index')->with('status', trim("Revista guardada. {$aviso}"));
    }

    /** La base borra en cascada: con columnas (también borradores) no se permite; su editorial sí se va, y la confirmación lo dice */
    public function destroy(Revista $revista): RedirectResponse
    {
        if ($revista->articulos()->exists()) {
            return redirect()->route('panel.revistas.edit', $revista)
                ->with('status', 'No se borró: la revista tiene columnas. Cámbialas de número o bórralas antes.');
        }

        $revista->delete();

        if ($revista->portada) {
            Storage::disk('public')->delete($revista->portada);
        }

        return redirect()->route('panel.revistas.index')->with('status', 'Revista borrada.');
    }

    private function formulario(Revista $revista, ?Revista $ultima = null): View
    {
        $convocados = $revista->exists ? $revista->convocados()->pluck('columnistas.id')->all() : [];

        return view('panel.revistas.form', [
            'revista' => $revista,
            'ultima' => $ultima,
            'temas' => Tema::orderBy('orden')->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'pdfs' => $this->pdfs($revista),
            'pdfMaximo' => $this->maximoMb(),
            'convocados' => $convocados,
            // Solo se puede convocar a quien tiene cuenta (o ya estaba convocado)
            'columnistas' => Columnista::whereNotNull('user_id')->orWhereIn('id', $convocados)->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'cuantas' => $revista->exists ? $revista->articulos()->count() : 0,
        ]);
    }

    /** PDF que ya están en el servidor, para elegir uno: nombre => texto */
    private function pdfs(Revista $revista): array
    {
        $pdfs = collect(Storage::disk('public')->files('Ediciones'))
            ->map(fn ($ruta) => basename($ruta))
            ->filter(fn ($nombre) => Str::endsWith(Str::lower($nombre), '.pdf'))
            ->mapWithKeys(fn ($nombre) => [$nombre => $nombre])
            ->all();

        // Si falta el archivo, se sigue ofreciendo: guardar no debe quitarlo sin que nadie lo pida
        if ($revista->pdf && ! isset($pdfs[$revista->pdf])) {
            $pdfs[$revista->pdf] = "{$revista->pdf} (no está en el servidor)";
        }

        return $pdfs;
    }

    private function maximoMb(): int
    {
        return (int) min(self::PDF_MAXIMO_MB, UploadedFile::getMaxFilesize() / 1024 / 1024);
    }

    /** Guarda el número y devuelve qué pasó con los correos de convocatoria */
    private function guardar(Request $request, Revista $revista): string
    {
        $datos = $this->validar($request, $revista);

        if (! $revista->exists || trim((string) $revista->titulo) !== $datos['titulo']) { // sin cambio de título, el enlace se mantiene
            $revista->slug = Slug::unico(Revista::class, $datos['titulo'], $revista->id, 'revista');
        }

        if (array_key_exists('descripcion', $datos) && ContenidoSeguro::esIgual($datos['descripcion'], $revista->descripcion)) {
            unset($datos['descripcion']);
        }

        $portadaAnterior = null;
        if ($portada = $request->file('portada')) {
            $portadaAnterior = $revista->portada;
            $revista->portada = $portada->store('portadas', 'public');
        }
        unset($datos['portada']);

        $revista->fill($datos);
        $this->guardarPdf($request, $revista);
        $revista->save();

        if ($portadaAnterior) {
            Storage::disk('public')->delete($portadaAnterior);
        }

        return $this->sincronizarConvocados($request, $revista);
    }

    private function validar(Request $request, Revista $revista): array
    {
        $datos = $request->validate([
            'titulo'             => ['required', 'string', 'max:255', Rule::unique('revistas', 'titulo')->ignore($revista->id)],
            'numero'             => ['nullable', 'integer', 'min:1', 'max:9999', Rule::unique('revistas', 'numero')->ignore($revista->id)],
            'edicion'            => 'nullable|string|max:40',
            'tema_id'            => 'nullable|exists:temas,id',
            'fecha_publicacion'  => 'required|date',
            'descripcion'        => 'nullable|string',
            'portada'            => 'nullable|image|max:4096',
            'pdf'                => ['nullable', 'string', 'max:255', function ($campo, $valor, $falla) use ($revista) {
                if ($valor !== $revista->pdf && ($valor !== basename($valor) || ! Storage::disk('public')->exists("Ediciones/{$valor}"))) {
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
            'titulo.unique' => 'Ya hay una revista con ese título.',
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
    private function sincronizarConvocados(Request $request, Revista $revista): string
    {
        if (! $request->boolean('convocados_enviado')) {
            return '';
        }

        $cambios = $revista->convocados()->sync($request->input('convocados', []));

        if (empty($cambios['attached'])) {
            return '';
        }

        if ($revista->publicada || ($revista->cierre_columnas && $revista->cierre_columnas->lt(today()))) {
            return 'No se enviaron correos de convocatoria: el número está publicado o su cierre ya pasó.';
        }

        $avisados = 0;
        $fallidos = [];

        foreach (Columnista::with('user')->whereIn('id', $cambios['attached'])->get() as $columnista) {
            if (! $usuario = $columnista->user) {
                continue;
            }

            // La convocatoria ya quedó guardada y no se reenvía: si el correo falla, hay que decir a quién
            try {
                $usuario->notify(new ConvocatoriaRevista($revista));
                $avisados++;
            } catch (\Throwable $e) {
                report($e);
                $fallidos[] = $usuario->email;
            }
        }

        $aviso = $avisados ? 'Avisamos la convocatoria por correo a ' . ($avisados === 1 ? 'una persona.' : "{$avisados} personas.") : '';

        if ($fallidos) {
            $aviso .= ' El correo no salió: avisa directamente a ' . implode(', ', $fallidos) . '.';
        }

        return trim($aviso);
    }
}
