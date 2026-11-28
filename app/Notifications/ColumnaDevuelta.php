<?php

namespace App\Notifications;

use App\Models\Articulo;
use Illuminate\Notifications\Messages\MailMessage;

class ColumnaDevuelta extends CorreoColumnista
{
    public function __construct(public Articulo $articulo)
    {
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->correo(
            $notifiable,
            "Tu columna «{$this->articulo->titulo}» tiene comentarios",
            [
                "Revisamos tu columna «{$this->articulo->titulo}» y te la devolvemos con algunos comentarios:",
            ],
            'Revisar y reenviar',
            route('escribir.edit', $this->articulo),
            $this->articulo->nota_editor,
        );
    }
}
