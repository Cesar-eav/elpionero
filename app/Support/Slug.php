<?php

namespace App\Support;

use Illuminate\Support\Str;

class Slug
{
    /**
     * Slug que no usa ningún otro registro del modelo: agrega -2, -3… si ya existe.
     * `porDefecto` es para los títulos sin letras ni números.
     *
     * @param class-string<\Illuminate\Database\Eloquent\Model> $modelo
     */
    public static function unico(string $modelo, string $titulo, ?int $ignorarId = null, string $porDefecto = 'publicacion'): string
    {
        // Se recorta para que el sufijo quepa en la columna
        $base = rtrim(Str::substr(Str::slug($titulo), 0, 240), '-') ?: $porDefecto;
        $slug = $base;
        $n = 2;

        while ($modelo::where('slug', $slug)->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
