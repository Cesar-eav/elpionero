<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Columnistas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/** Enlace de bienvenida del correo de invitación: la persona define su contraseña y queda dentro */
class InvitacionController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.bienvenida', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'password.required' => 'Escribe una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ]);

        $entrante = null;

        $status = Password::broker(Columnistas::BROKER)->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request, &$entrante) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                    // Abrió el enlace que le llegó: el correo es suyo
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                $entrante = $user;
            }
        );

        if ($status !== Password::PASSWORD_RESET || ! $entrante) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'El enlace no es válido o ya venció. Escríbenos y te mandamos uno nuevo.',
            ]);
        }

        Auth::login($entrante);
        $request->session()->regenerate();

        return redirect($entrante->inicio())->with('status', '¡Bienvenido/a! Ya puedes escribir tu primera columna.');
    }
}
