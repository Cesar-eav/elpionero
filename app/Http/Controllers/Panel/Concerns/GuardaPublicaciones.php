<?php

namespace App\Http\Controllers\Panel\Concerns;

use App\Support\ContenidoSeguro;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Guardar y borrar columnas, noticias, entrevistas y editoriales: enlace, texto e imágenes */
trait GuardaPublicaciones
{
    /**
     * @param array $datos   lo que devolvió validate()
     * @param string $texto  campo con el HTML del editor
     * @param array $imagenes  campos de imagen
     * @param string $enlaceSiNoHay  enlace para los títulos sin letras ni números
     */
    private function guardar(Model $pieza, array $datos, string $texto, array $imagenes = [], string $carpeta = '', string $enlaceSiNoHay = 'publicacion'): void
    {
        $enlace = $datos['slug'] ?? null; // solo en los formularios que dejan escribirlo
        unset($datos['slug']);

        if ($enlace) {
            if ($enlace !== $pieza->slug) {
                $pieza->slug = Slug::unico($pieza::class, $enlace, $pieza->getKey(), $enlaceSiNoHay);
            }
        // Sin cambio de título el enlace se mantiene, para no romper lo ya compartido
        } elseif (! $pieza->exists || trim((string) $pieza->titulo) !== $datos['titulo']) {
            $pieza->slug = Slug::unico($pieza::class, $datos['titulo'], $pieza->getKey(), $enlaceSiNoHay);
        }

        // Los textos antiguos solo se tocan si la persona los cambió
        if (! ContenidoSeguro::esIgual($datos[$texto], $pieza->{$texto})) {
            // limpiar() no admite h1 y lo borraría con su texto
            $pieza->{$texto} = ContenidoSeguro::limpiar(preg_replace('~<(/?)h1\b~i', '<$1h2', $datos[$texto]));
        }
        unset($datos[$texto]);

        $reemplazadas = [];
        foreach ($imagenes as $campo) {
            $archivo = $datos[$campo] ?? null;
            unset($datos[$campo]);

            if ($archivo instanceof UploadedFile) {
                $reemplazadas[] = $pieza->{$campo};
                $pieza->{$campo} = $archivo->store($carpeta, 'public');
            }
        }

        $pieza->fill($datos)->save();

        $this->borrarArchivos($reemplazadas);
    }

    private function borrarArchivos(array $rutas): void
    {
        Storage::disk('public')->delete(array_values(array_filter($rutas)));
    }
}
