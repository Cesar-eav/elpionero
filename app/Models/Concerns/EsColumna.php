<?php

namespace App\Models\Concerns;

use App\Models\Tema;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lo que tienen en común una columna de la revista (Articulo) y una de Cable a Tierra, para
 * mostrarlas juntas en la portada, en /columnas y en los temas.
 */
trait EsColumna
{
    abstract public function enlace(): string;

    /** Fecha con la que se ordena y se muestra */
    abstract public function fecha(): ?Carbon;

    /** Quiénes firman: [['nombre', 'oficio', 'foto', 'enlace'], …] (null lo que falte) */
    abstract public function firmas(): array;

    /** Tipo de pieza, para rotularla */
    abstract public function rotulo(): string;

    /** Foto propia de la columna (no el retrato de quien firma) */
    public function foto(): ?string
    {
        return $this->imagen_desktop ?: $this->imagen;
    }

    public function tema(): BelongsTo
    {
        return $this->belongsTo(Tema::class);
    }

    public function temaEfectivo(): ?Tema
    {
        return $this->tema;
    }

    public function extracto(int $largo = 180): string
    {
        return Texto::extracto($this->resumen ?: $this->contenido, $largo);
    }

    public function minutosLectura(): int
    {
        return Texto::minutos($this->contenido);
    }
}
