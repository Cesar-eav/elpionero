<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Denuncia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Denuncias ciudadanas: revisar, publicar o borrar */
class DenunciaController extends Controller
{
    public const ESTADOS = ['pendiente' => 'Pendientes', 'aprobada' => 'Aprobadas'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $estado = (string) $request->query('estado');
        $estado = array_key_exists($estado, self::ESTADOS) ? $estado : null;

        $denuncias = Denuncia::query()
            ->when($estado, fn ($consulta) => $consulta->where('estado', $estado))
            ->when($q !== '', fn ($consulta) => $consulta->where(fn ($w) => $w->where('titulo', 'like', "%{$q}%")
                ->orWhere('descripcion', 'like', "%{$q}%")
                ->orWhere('ubicacion', 'like', "%{$q}%")
                ->orWhere('nombre', 'like', "%{$q}%")))
            ->orderByRaw("CASE estado WHEN 'pendiente' THEN 0 ELSE 1 END")
            ->latest()->latest('id')
            ->paginate(10)->withQueryString();

        return view('panel.denuncias.index', ['denuncias' => $denuncias, 'estados' => self::ESTADOS]);
    }

    public function aprobar(Denuncia $denuncia): RedirectResponse
    {
        if ($denuncia->estado !== 'pendiente') {
            return back()->with('status', 'No se cambió nada: esa denuncia ya estaba aprobada.');
        }

        $denuncia->update([
            'estado' => 'aprobada',
            'approved_at' => now(),
            'slug' => $denuncia->slug ?: Denuncia::generarSlug($denuncia->titulo ?: 'denuncia-' . $denuncia->id),
        ]);

        return back()->with('status', 'Denuncia aprobada: ya está publicada.');
    }

    /** Solo las pendientes: desde una pantalla vieja no se borra una que ya se publicó */
    public function rechazar(Denuncia $denuncia): RedirectResponse
    {
        if ($denuncia->estado !== 'pendiente') {
            return back()->with('status', 'No se borró: esa denuncia ya estaba aprobada.');
        }

        $this->borrar($denuncia);

        return back()->with('status', 'Denuncia rechazada y borrada.');
    }

    public function destroy(Denuncia $denuncia): RedirectResponse
    {
        $this->borrar($denuncia);

        return back()->with('status', 'Denuncia borrada.');
    }

    private function borrar(Denuncia $denuncia): void
    {
        $denuncia->delete();
        Storage::disk('public')->delete($denuncia->fotos());
    }
}
