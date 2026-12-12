<?php

namespace App\Support;

use App\Models\Editorial;
use App\Models\Entrevista;
use App\Models\Noticia;
use Illuminate\Support\Collection;

/**
 * Buscador del sitio. Exige que aparezcan todas las palabras, sin importar tildes ni mayúsculas, y pone
 * primero lo que coincide en el titular o en la firma. Solo mira contenido publicado.
 */
class Buscador
{
    public const TIPOS = ['columnas' => 'Columnas', 'entrevistas' => 'Entrevistas', 'editoriales' => 'Editoriales', 'noticias' => 'Notas'];

    private const LARGO_EXTRACTO = 190;

    /** Cada resultado: tipo, rotulo, titulo, enlace, firma, fecha y extracto */
    public static function buscar(string $consulta): Collection
    {
        $frase = self::simple(trim($consulta));
        $palabras = array_unique(preg_split('/[^\p{L}\p{N}]+/u', $frase, -1, PREG_SPLIT_NO_EMPTY));

        if (! $palabras) {
            return collect();
        }

        return self::todo()
            ->map(fn (array $r) => $r + ['puntos' => self::puntos($r, $frase, $palabras)])
            ->filter(fn (array $r) => $r['puntos'] > 0)
            ->sort(fn ($a, $b) => [$b['puntos'], $b['fecha']?->timestamp] <=> [$a['puntos'], $a['fecha']?->timestamp])
            ->map(fn (array $r) => $r + ['extracto' => self::extracto($r['texto'], $palabras)])
            ->values();
    }

    private static function todo(): Collection
    {
        $pieza = fn ($tipo, $rotulo, $modelo, $firma, $fecha, $texto) => [
            'tipo' => $tipo, 'rotulo' => $rotulo, 'titulo' => $modelo->titulo, 'enlace' => $modelo->enlace(),
            'firma' => (string) $firma, 'fecha' => $fecha, 'texto' => Texto::plano($texto),
        ];

        return collect()
            ->concat(Columnas::todas()->map(fn ($c) => $pieza('columnas', $c->rotulo(), $c,
                collect($c->firmas())->pluck('nombre')->join(', ', ' y '), $c->fecha(), $c->resumen . '</p>' . $c->contenido)))
            ->concat(Entrevista::all()->map(fn ($e) => $pieza('entrevistas', 'Entrevista', $e,
                $e->entrevistado, $e->fecha_publicacion, $e->cargo . '</p>' . $e->contenido)))
            ->concat(Editorial::publicadas()->with('revista')->get()->map(fn ($e) => $pieza('editoriales', 'Editorial', $e,
                '', $e->fecha(), $e->contenido)))
            ->concat(Noticia::all()->map(fn ($n) => $pieza('noticias', 'Nota', $n,
                '', $n->fecha_publicacion, $n->resumen . '</p>' . $n->cuerpo)));
    }

    private static function puntos(array $r, string $frase, array $palabras): int
    {
        [$titulo, $firma, $texto] = [self::simple($r['titulo']), self::simple($r['firma']), self::simple($r['texto'])];
        $puntos = str_contains($titulo, $frase) ? 50 : 0;

        foreach ($palabras as $palabra) {
            $suma = (str_contains($titulo, $palabra) ? 20 : 0)
                + (str_contains($firma, $palabra) ? 20 : 0)
                + min(5, substr_count($texto, $palabra));

            if (! $suma) {
                return 0;
            }
            $puntos += $suma;
        }

        return $puntos;
    }

    /** Trozo del texto donde aparece lo buscado */
    private static function extracto(string $texto, array $palabras): string
    {
        $simple = self::simple($texto);
        $lugares = array_filter(array_map(fn ($p) => mb_strpos($simple, $p), $palabras), fn ($l) => $l !== false);
        $desde = $lugares ? max(0, min($lugares) - 70) : 0;

        if ($desde > 0) {
            $desde = (mb_strpos($texto, ' ', $desde) ?: $desde) + 1; // desde una palabra completa
        }

        return ($desde ? '…' : '') . Texto::extracto(e(mb_substr($texto, $desde)), self::LARGO_EXTRACTO);
    }

    /** Minúsculas y sin tildes, con el mismo largo que el original */
    private static function simple(string $texto): string
    {
        return strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
