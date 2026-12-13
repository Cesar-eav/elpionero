<?php

namespace App\Support;

use App\Models\Columnista;
use App\Models\SolicitudColumnista;
use App\Models\User;
use App\Notifications\InvitacionColumnista;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Cuentas de columnista: el acceso siempre llega por correo, nunca hay registro abierto */
class Columnistas
{
    /** Broker con enlaces de 7 días (config/auth.php → passwords.invitaciones) */
    public const BROKER = 'invitaciones';

    /**
     * Crea (o reutiliza) la cuenta de un columnista y le manda el enlace para definir su contraseña.
     * Sirve también para reenviar la invitación.
     */
    public static function invitar(Columnista $columnista): User
    {
        $correo = Str::lower(trim((string) $columnista->email));

        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'El columnista necesita un correo válido para recibir la invitación.']);
        }

        $user = DB::transaction(function () use ($columnista, $correo) {
            $user = $columnista->user;

            if (! $user) {
                $user = User::where('email', $correo)->first();

                if ($user?->esAdmin()) {
                    throw ValidationException::withMessages(['email' => 'Ese correo es de una cuenta del equipo.']);
                }

                if ($user && $user->columnista && $user->columnista->id !== $columnista->id) {
                    throw ValidationException::withMessages(['email' => 'Ese correo ya está vinculado a otro columnista.']);
                }

                $user ??= User::create([
                    'name' => $columnista->nombre,
                    'email' => $correo,
                    'password' => Str::random(40), // la define la persona desde el enlace
                    'rol' => 'columnista',
                ]);

                $columnista->user()->associate($user)->save();
            }

            return $user;
        });

        $token = Password::broker(self::BROKER)->createToken($user);
        $user->notify(new InvitacionColumnista($token));

        return $user;
    }

    /** Desde una solicitud de «Quiero escribir»: crea el columnista (si no existe) e invita */
    public static function invitarSolicitud(SolicitudColumnista $solicitud): User
    {
        if (! $solicitud->correo) {
            throw ValidationException::withMessages(['correo' => 'La solicitud no tiene correo. Agrégalo antes de invitar.']);
        }

        $columnista = $solicitud->columnista
            ?? Columnista::where('email', $solicitud->correo)->first()
            ?? Columnista::create([
                'nombre' => $solicitud->nombre,
                'email' => $solicitud->correo,
                'bio' => $solicitud->sobre_mi,
            ]);

        $user = self::invitar($columnista);

        $solicitud->update(['columnista_id' => $columnista->id, 'estado' => 'aceptada']);

        return $user;
    }

    /** Borra una foto que se dejó de usar. Varias fichas pueden compartirla: solo se va si ya no la usa ninguna */
    public static function borrarFoto(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'columnistas/') && ! Columnista::where('foto', $ruta)->exists()) {
            Storage::disk('public')->delete($ruta);
        }
    }

    /** sin_cuenta | invitado (aún no entra nunca) | activo */
    public static function estadoCuenta(Columnista $columnista): string
    {
        if (! $columnista->user) {
            return 'sin_cuenta';
        }

        return $columnista->user->email_verified_at ? 'activo' : 'invitado';
    }
}
