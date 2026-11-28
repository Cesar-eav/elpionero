<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SolicitudColumnista;
use App\Support\Columnistas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Panel: solicitudes del botón «Quiero escribir» */
class SolicitudColumnistaApiController extends Controller
{
    public function index(Request $request)
    {
        $query = SolicitudColumnista::with('columnista.user:id,email_verified_at');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        $solicitudes = $query
            ->orderByRaw("CASE estado WHEN 'pendiente' THEN 0 WHEN 'contactada' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate($request->get('per_page', 20));

        $respuesta = $solicitudes->toArray();
        $respuesta['pendientes'] = SolicitudColumnista::where('estado', 'pendiente')->count();

        return response()->json($respuesta);
    }

    /** Cambiar estado o corregir el correo antes de invitar */
    public function update(Request $request, SolicitudColumnista $solicitud)
    {
        $data = $request->validate([
            'estado' => ['sometimes', Rule::in(SolicitudColumnista::ESTADOS)],
            'correo' => 'sometimes|nullable|email|max:150',
        ]);

        $solicitud->update($data);

        return response()->json(['message' => 'Solicitud actualizada', 'data' => $solicitud->load('columnista')]);
    }

    /** Crea el columnista y su cuenta, y le manda el acceso por correo */
    public function invitar(SolicitudColumnista $solicitud)
    {
        Columnistas::invitarSolicitud($solicitud);

        return response()->json([
            'message' => "Invitación enviada a {$solicitud->correo}",
            'data' => $solicitud->fresh('columnista'),
        ]);
    }

    public function destroy(SolicitudColumnista $solicitud)
    {
        $solicitud->delete();

        return response()->json(['message' => 'Solicitud eliminada']);
    }
}
