<?php

namespace App\Http\Controllers;

use App\Models\SolicitudColumnista;
use App\Support\Telegram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Botón «Quiero escribir»: guarda la solicitud (se revisa en el panel) y avisa al equipo por Telegram */
class SolicitudColumnistaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Trampa para bots: un humano nunca ve ni llena este campo
        if ($request->filled('web')) {
            return response()->json(['ok' => true]);
        }

        $data = $request->validate([
            'nombre' => 'required|string|max:100',
            'correo' => 'nullable|email|max:150|required_without:whatsapp',
            'whatsapp' => 'nullable|string|max:30|required_without:correo',
            'sobre_mi' => 'nullable|string|max:1000',
            'tema_propuesto' => 'nullable|string|max:255',
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'correo.required_without' => 'Indica un WhatsApp o un correo.',
            'whatsapp.required_without' => 'Indica un WhatsApp o un correo.',
            'correo.email' => 'El correo no es válido.',
        ]);

        $solicitud = SolicitudColumnista::create($data);

        // Si Telegram falla la solicitud igual queda en el panel: no se le muestra error a la persona
        Telegram::enviar(
            "✍️ <b>Quiere escribir en El Pionero</b>\n"
            . 'Nombre: ' . e($solicitud->nombre) . "\n"
            . ($solicitud->whatsapp ? 'WhatsApp: ' . e($solicitud->whatsapp) . "\n" : '')
            . ($solicitud->correo ? 'Correo: ' . e($solicitud->correo) . "\n" : '')
            . ($solicitud->tema_propuesto ? 'Tema: ' . e($solicitud->tema_propuesto) . "\n" : '')
            . ($solicitud->sobre_mi ? 'Sobre mí: ' . e($solicitud->sobre_mi) . "\n" : '')
            . "\nRevísala en " . url('/dashboard-vue/solicitudes'),
            'quiero-escribir'
        );

        return response()->json(['ok' => true]);
    }
}
