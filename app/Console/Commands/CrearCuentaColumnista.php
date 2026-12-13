<?php

namespace App\Console\Commands;

use App\Models\Columnista;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cuenta de columnista lista para entrar, sin pasar por el correo de invitación. Para lo habitual está
 * «Invitar» en el panel; esto sirve para probar o cuando el correo no llega.
 */
class CrearCuentaColumnista extends Command
{
    protected $signature = 'columnista:cuenta {correo} {nombre : Como firma sus columnas}';

    protected $description = 'Crea una cuenta de columnista y muestra su contraseña (solo esa vez)';

    public function handle(): int
    {
        $correo = Str::lower(trim($this->argument('correo')));
        $nombre = trim($this->argument('nombre'));

        if (! filter_var($correo, FILTER_VALIDATE_EMAIL) || $nombre === '') {
            $this->error('Faltan un correo válido y un nombre.');

            return self::FAILURE;
        }

        // No toca cuentas ni fichas que ya existen: esas se invitan desde el panel
        if (User::where('email', $correo)->exists() || Columnista::where('email', $correo)->exists()) {
            $this->error('Ese correo ya está en uso. Invítalo desde el panel, en Columnistas.');

            return self::FAILURE;
        }

        $clave = Str::password(14, symbols: false);

        DB::transaction(function () use ($correo, $nombre, $clave) {
            $user = User::create(['name' => $nombre, 'email' => $correo, 'password' => $clave, 'rol' => 'columnista']);
            $user->forceFill(['email_verified_at' => now()])->save(); // = «activo» en el panel

            Columnista::create(['nombre' => $nombre, 'email' => $correo])->user()->associate($user)->save();
        });

        $this->info('Cuenta creada. Entra por ' . route('login'));
        $this->line("Correo: {$correo}");
        $this->line("Contraseña: {$clave}");

        return self::SUCCESS;
    }
}
