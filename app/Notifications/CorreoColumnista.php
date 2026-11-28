<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base de los correos a columnistas (plantilla emails/columnista, en castellano).
 * Sin cola a propósito: se envía en el mismo request, no depende de un worker.
 */
abstract class CorreoColumnista extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    protected function correo(object $notifiable, string $asunto, array $parrafos, ?string $boton = null, ?string $url = null, ?string $nota = null): MailMessage
    {
        $nombre = trim(strtok((string) $notifiable->name, ' ') ?: '');

        return (new MailMessage)
            ->subject($asunto)
            ->view('emails.columnista', [
                'saludo' => $nombre ? "Hola, {$nombre}:" : 'Hola:',
                'parrafos' => $parrafos,
                'boton' => $boton,
                'url' => $url,
                'nota' => $nota,
            ]);
    }
}
