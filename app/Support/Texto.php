<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Ayudas para mostrar los textos de la revista */
class Texto
{
    private const PALABRAS_POR_MINUTO = 220;

    /** Etiquetas que pueden quedar abiertas al partir un párrafo en dos */
    private const EN_LINEA = 'strong|b|em|i|u|s|span|a';

    /**
     * Prepara el HTML guardado para leerlo: las columnas pegadas desde Word traen todos sus párrafos
     * dentro de un solo <p>, separados por líneas en blanco. Cada uno pasa a ser un <p> de verdad.
     * También saca los párrafos vacíos que deja el editor.
     */
    public static function parrafos(?string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", (string) $html);

        $html = preg_replace_callback('/<p\b([^>]*)>(.*?)<\/p>/s', function (array $m) {
            $partes = preg_split('/\n[\s\x{00a0}]*\n\s*/u', trim($m[2]));
            $abiertas = [];
            $salida = '';

            foreach ($partes as $parte) {
                $parte = implode('', array_column($abiertas, 1)) . trim($parte);
                $abiertas = self::etiquetasAbiertas($parte);
                foreach (array_reverse($abiertas) as [$nombre]) {
                    $parte .= "</{$nombre}>";
                }
                $salida .= "<p{$m[1]}>" . self::unirLineas($parte) . '</p>';
            }

            return $salida;
        }, $html) ?? $html;

        return preg_replace('/<p\b[^>]*>(?:\s|&nbsp;|\x{00a0}|<br\s*\/?>|<\/?(?:strong|b|em|i|u|s|span)\b[^>]*>)*<\/p>/u', '', $html) ?? $html;
    }

    /** Comienzo del texto, sin HTML, cortado en una palabra completa */
    public static function extracto(?string $html, int $largo = 180): string
    {
        $texto = self::plano($html);
        $corto = Str::limit($texto, $largo, '', preserveWords: true);

        return $corto === $texto ? $texto : rtrim($corto, " ,;:.–—-") . '…';
    }

    public static function minutos(?string $html): int
    {
        $palabras = preg_match_all('/[\p{L}\p{N}]+/u', self::plano($html));

        return max(1, (int) round($palabras / self::PALABRAS_POR_MINUTO));
    }

    public static function plano(?string $html): string
    {
        $texto = preg_replace('/<(?:br|\/p|\/h[1-6]|\/li|\/td)\b[^>]*>/i', ' ', (string) $html);
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $texto) ?? '');
    }

    /** «14 de octubre de 2026», en castellano aunque la app esté en inglés */
    public static function fecha(?Carbon $fecha, string $formato = 'D [de] MMMM [de] YYYY'): string
    {
        return $fecha ? $fecha->copy()->locale('es')->isoFormat($formato) : '';
    }

    /**
     * Saltos simples dentro de un párrafo. Si todas las líneas tienen largo de renglón, el texto viene
     * copiado de un PDF y el corte no significa nada; si no, es un salto a propósito (una lista, p. ej.).
     */
    private static function unirLineas(string $parrafo): string
    {
        $lineas = preg_split('/\s*\n\s*/', $parrafo);
        $largos = array_map(fn ($l) => mb_strlen(strip_tags($l)), array_slice($lineas, 0, -1));
        $esRenglon = $largos && min($largos) >= 45 && max($largos) <= 110;

        return implode($esRenglon ? ' ' : '<br>', $lineas);
    }

    /** [[nombre, etiqueta completa], …] de las etiquetas en línea que quedaron sin cerrar */
    private static function etiquetasAbiertas(string $html): array
    {
        $pila = [];
        preg_match_all('/<(\/?)(' . self::EN_LINEA . ')\b[^>]*>/i', $html, $etiquetas, PREG_SET_ORDER);

        foreach ($etiquetas as [$etiqueta, $cierre, $nombre]) {
            $nombre = strtolower($nombre);
            if ($cierre === '') {
                $pila[] = [$nombre, $etiqueta];
            } elseif ($pila && end($pila)[0] === $nombre) {
                array_pop($pila);
            }
        }

        return $pila;
    }
}
