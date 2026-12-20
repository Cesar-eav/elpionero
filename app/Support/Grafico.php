<?php

namespace App\Support;

/**
 * Cuentas de los gráficos de Data Valparaíso: escalas, marcas del eje y formato chileno de los números.
 * Funciones puras (sin vistas ni base) para poder probarlas solas.
 */
class Grafico
{
    /** 1234567.8 → «1.234.567,8» */
    public static function numero(float|int $valor, int $decimales = 0): string
    {
        return number_format($valor, $decimales, ',', '.');
    }

    /** Para el eje: 280000 → «280 mil», 11000000 → «11 mill.» */
    public static function corto(float|int $valor): string
    {
        $abs = abs($valor);

        return match (true) {
            $abs >= 1_000_000 => self::numero($valor / 1_000_000, fmod($abs, 1_000_000) ? 1 : 0) . ' mill.',
            $abs >= 10_000 => self::numero($valor / 1000, fmod($abs, 1000) ? 1 : 0) . ' mil',
            default => self::numero($valor, floor($valor) == $valor ? 0 : 1),
        };
    }

    /** Pesos en palabras, igual que pesos() de resources/js/datos/cuentas.js: «$140 mil millones», «$434.948» */
    public static function pesos(float|int $valor): string
    {
        $signo = $valor < 0 ? '−' : '';
        $abs = abs($valor);
        $corto = fn (float $v) => preg_replace('/,0$/', '', self::numero($v, 1));

        return $signo . '$' . match (true) {
            $abs >= 1e9 => $corto($abs / 1e9) . ' mil millones',
            $abs >= 1e8 => self::numero($abs / 1e6) . ' millones',
            $abs >= 1e6 => $corto($abs / 1e6) . ' millones',
            default => self::numero($abs),
        };
    }

    /** pesos() en dos partes, para una cifra grande: ['$140', 'mil millones'] o ['$434.948', ''] */
    public static function pesosPartes(float|int $valor): array
    {
        return array_pad(explode(' ', self::pesos($valor), 2), 2, '');
    }

    /** Colores de las marcas: lo que se destaca en rojo (texto), el contexto en tinta y luego en gris */
    public const DESTACADO = '#c0301e';
    public const CONTEXTO = ['#111111', '#8f877b', '#5c564e'];

    /**
     * Color de cada serie: va destacada la que se pida, si no la comuna de Valparaíso y, si no está, la última
     * serie (la más reciente); las demás toman los colores de contexto en orden fijo.
     *
     * @param  array<int, string>  $nombres
     * @return array<int, string>
     */
    public static function colores(array $nombres, ?int $destacar = null): array
    {
        $destacada = $destacar ?? collect($nombres)->search(fn ($n) => str_starts_with($n, 'Comuna'));
        $destacada = $destacada === false ? count($nombres) - 1 : $destacada;

        $contexto = self::CONTEXTO;
        $colores = [];
        foreach ($nombres as $i => $nombre) {
            $colores[$i] = $i === $destacada ? self::DESTACADO : (array_shift($contexto) ?? self::CONTEXTO[1]);
        }

        return $colores;
    }

    /** Variación porcentual de $desde a $hasta (null si no se puede calcular) */
    public static function variacion(float|int $desde, float|int $hasta): ?float
    {
        return $desde == 0 ? null : ($hasta - $desde) / abs($desde) * 100;
    }

    /** «+4,4 %» / «−3,9 %»: con signo y el menos tipográfico */
    public static function conSigno(float $valor, int $decimales = 1): string
    {
        $texto = self::numero(abs($valor), $decimales);

        return match (true) {
            round($valor, $decimales) > 0 => "+{$texto}",
            round($valor, $decimales) < 0 => "−{$texto}",
            default => $texto,
        };
    }

    /**
     * Marcas «redondas» del eje que cubren [$min, $max]: 1, 2, 2,5 o 5 por potencia de 10.
     *
     * @return array<int, float>
     */
    public static function marcas(float $min, float $max, int $cuantas = 4): array
    {
        if ($min == $max) {
            $min -= abs($min) * 0.1 ?: 1;
            $max += abs($max) * 0.1 ?: 1;
        }

        $bruto = ($max - $min) / max(1, $cuantas);
        $potencia = 10 ** floor(log10($bruto));
        $paso = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $potencia)->first(fn ($p) => $p >= $bruto);

        $desde = floor($min / $paso) * $paso;
        $hasta = ceil($max / $paso) * $paso;

        $marcas = [];
        for ($v = $desde; $v <= $hasta + $paso / 2; $v += $paso) {
            $marcas[] = round($v, 10);
        }

        return $marcas;
    }

    /** Posición de $valor entre $min y $max, de 0 a 100 */
    public static function posicion(float $valor, float $min, float $max): float
    {
        return $max == $min ? 50.0 : round(($valor - $min) / ($max - $min) * 100, 3);
    }

    /**
     * Dominio del eje vertical de un gráfico de líneas: marcas redondas en torno a los datos, sin forzar el cero
     * (en población el cero aplasta la curva). Si los datos cruzan el cero, el cero queda dentro; si no bajan de
     * cero, el margen tampoco (no hay montos negativos que mostrar).
     *
     * @param  array<int, float|int>  $valores
     * @return array<int, float>
     */
    public static function ejeLineas(array $valores): array
    {
        $min = min($valores);
        $max = max($valores);
        $margen = ($max - $min) * 0.15 ?: abs($max) * 0.05;

        $desde = $min >= 0 ? max(0, $min - $margen) : $min - $margen;

        return self::marcas($desde, $max + $margen);
    }

    /**
     * Puntos SVG («x,y x,y») de una serie en un lienzo de 100 × 100 (y crece hacia abajo).
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $puntos
     */
    public static function trazo(array $puntos, float $xMin, float $xMax, float $yMin, float $yMax): string
    {
        return collect($puntos)
            ->map(fn ($p) => self::posicion($p[0], $xMin, $xMax) . ',' . (100 - self::posicion($p[1], $yMin, $yMax)))
            ->implode(' ');
    }
}
