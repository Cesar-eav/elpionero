<?php

namespace App\Notifications;

use App\Models\Revista;
use Illuminate\Notifications\Messages\MailMessage;

/** Se le habilitó para escribir en un número específico */
class ConvocatoriaRevista extends CorreoColumnista
{
    public function __construct(public Revista $revista)
    {
    }

    public function toMail(object $notifiable): MailMessage
    {
        $parrafos = ["Te invitamos a escribir una columna para «{$this->revista->titulo}»."];

        if ($this->revista->descripcion) {
            $parrafos[] = 'El tema del número: ' . trim(strip_tags($this->revista->descripcion));
        }

        if ($this->revista->cierre_columnas) {
            $parrafos[] = 'Recibimos columnas hasta el ' . $this->revista->cierre_columnas->locale('es')->isoFormat('D [de] MMMM [de] YYYY') . '.';
        }

        $parrafos[] = 'Al crear tu columna, elige este número en «¿Para dónde escribes?».';

        return $this->correo($notifiable, "Convocatoria: {$this->revista->titulo}", $parrafos, 'Escribir mi columna', route('escribir.create', ['revista' => $this->revista->id]));
    }
}
