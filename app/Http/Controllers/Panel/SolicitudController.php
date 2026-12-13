<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SolicitudColumnista;
use App\Support\Columnistas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Solicitudes del botón «Quiero escribir» */
class SolicitudController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado');
        $estado = in_array($estado, SolicitudColumnista::ESTADOS, true) ? $estado : null;

        $solicitudes = SolicitudColumnista::with('columnista')
            ->when($estado, fn ($consulta) => $consulta->where('estado', $estado))
            ->orderByRaw("CASE estado WHEN 'pendiente' THEN 0 WHEN 'contactada' THEN 1 ELSE 2 END")
            ->latest()->latest('id')
            ->paginate(20)->withQueryString();

        return view('panel.solicitudes.index', compact('solicitudes', 'estado'));
    }

    /** Cambiar el estado o corregir el correo antes de invitar */
    public function update(Request $request, SolicitudColumnista $solicitud): RedirectResponse
    {
        $solicitud->update($request->validate([
            'estado' => ['sometimes', 'required', Rule::in(SolicitudColumnista::ESTADOS)],
            'correo' => 'sometimes|nullable|email|max:150',
        ]));

        return $this->volver($solicitud, "Solicitud de {$solicitud->nombre} actualizada.");
    }

    /** Crea el columnista y su cuenta, y le manda el acceso por correo */
    public function invitar(SolicitudColumnista $solicitud): RedirectResponse
    {
        try {
            $user = Columnistas::invitarSolicitud($solicitud);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return $this->volver($solicitud, "El correo para {$solicitud->nombre} no salió. Vuelve a intentarlo más tarde.");
        }

        return $this->volver($solicitud, "Invitación enviada a {$user->email}.");
    }

    public function destroy(SolicitudColumnista $solicitud): RedirectResponse
    {
        $solicitud->delete();

        return back()->with('status', 'Solicitud borrada.');
    }

    private function volver(SolicitudColumnista $solicitud, string $aviso): RedirectResponse
    {
        return back()->withFragment("solicitud-{$solicitud->id}")->with('status', $aviso);
    }
}
