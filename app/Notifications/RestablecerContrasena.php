<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/** Enlace para cambiar la contraseña, pedido desde «Olvidé mi contraseña» */
class RestablecerContrasena extends CorreoColumnista
{
    public function __construct(public string $token)
    {
    }

    public function url(object $notifiable): string
    {
        return route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutos = config('auth.passwords.users.expire');

        return $this->correo(
            $notifiable,
            'Cambia tu contraseña de El Pionero',
            [
                'Recibimos una solicitud para cambiar la contraseña de tu cuenta en El Pionero de Valparaíso.',
                "Elige una nueva con el botón de abajo. El enlace dura {$minutos} minutos.",
                'Si no la pediste, no tienes que hacer nada: tu contraseña sigue siendo la misma.',
            ],
            'Cambiar mi contraseña',
            $this->url($notifiable),
        );
    }
}
