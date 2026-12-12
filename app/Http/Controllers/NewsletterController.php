<?php

namespace App\Http\Controllers;
use App\Models\Suscriptor;

use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function index()
    {
        $suscriptores = Suscriptor::latest()->paginate(20); // Paginación

        return view('admin.suscriptores.suscriptores', compact('suscriptores'));
    }

    public function subscribe(Request $request)
    {
        $request->validateWithBag('suscripcion', [
            'email' => 'required|email|max:255|unique:suscriptores,email',
        ], [
            'email.required' => 'Escribe tu correo.',
            'email.email' => 'Revisa el correo: le falta algo.',
            'email.unique' => 'Este correo ya está suscrito.',
        ]);

        Suscriptor::create([
            'email' => $request->email,
        ]);

        return back()->with('success', '¡Gracias! Quedaste suscrito a El Pionero.');
    }
}
