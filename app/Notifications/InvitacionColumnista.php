<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/** Enlace de bienvenida: la persona define su contraseña y entra a /escribir */
class InvitacionColumnista extends CorreoColumnista
{
    public function __construct(public string $token)
    {
    }

    public function url(object $notifiable): string
    {
        return route('bienvenida', ['token' => $this->token, 'email' => $notifiable->email]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->correo(
            $notifiable,
            'Tu acceso para escribir en El Pionero',
            [
                'Ya tienes tu cuenta de columnista en El Pionero de Valparaíso.',
                'Desde ahí podrás escribir tus columnas, guardarlas como borrador y enviarlas a revisión. Puedes escribir sobre el tema del número cuando te convoquemos, o sobre lo que quieras.',
                'Para entrar, define tu contraseña con el botón de abajo. El enlace dura 7 días; si vence, pídenos uno nuevo.',
            ],
            'Definir mi contraseña',
            $this->url($notifiable),
        );
    }
}
