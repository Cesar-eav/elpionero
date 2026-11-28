<?php

namespace App\Notifications;

use App\Models\Articulo;
use Illuminate\Notifications\Messages\MailMessage;

class ColumnaAprobada extends CorreoColumnista
{
    public function __construct(public Articulo $articulo)
    {
    }

    public function toMail(object $notifiable): MailMessage
    {
        $libre = ! $this->articulo->revista_id;
        $publicada = $libre || $this->articulo->revista?->publicada;

        $parrafos = ["Aprobamos tu columna «{$this->articulo->titulo}». ¡Gracias por escribir!"];
        $parrafos[] = $publicada
            ? 'Ya está publicada en el sitio.'
            : "Se publicará junto con «{$this->articulo->revista->titulo}», cuando salga el número.";

        return $this->correo(
            $notifiable,
            "Aprobamos tu columna «{$this->articulo->titulo}»",
            $parrafos,
            $publicada ? 'Ver mi columna' : 'Ir a mis columnas',
            $publicada ? route('inicio.articulo', $this->articulo->slug) : route('escribir.index'),
            $this->articulo->nota_editor,
        );
    }
}
