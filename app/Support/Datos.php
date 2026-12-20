<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Data Valparaíso: los indicadores viven en resources/data/valparaiso/{clave}.json, uno por archivo, con su
 * fuente y la fecha de consulta. Se versionan con el código: para corregir un dato se edita el JSON.
 *
 * Formato: clave, titulo, tipo (lineas | barras), unidad, decimales, origen, fuentes [{nombre, url}],
 * consultado (AAAA-MM-DD), nota, agrupar (barras: deja los N mayores y suma el resto) y
 * series [{nombre, puntos: [[x, valor], ...]}].
 */
class Datos
{
    /**
     * Secciones de la página, en orden: clave => [título, indicadores, temas de la revista].
     * El texto de cada una va en resources/views/datos/secciones/{clave}.blade.php.
     */
    public const SECCIONES = [
        'poblacion' => ['Población', ['poblacion-historica', 'poblacion-variacion', 'poblacion-edades', 'poblacion-rasgos'], ['patrimonio']],
        'pobreza' => ['Pobreza', ['pobreza-casen', 'pobreza-actual', 'pobreza-serie', 'pobreza-largo-plazo'], []],
        'trabajo' => ['Trabajo y empresas', ['desocupacion', 'trabajadores-total', 'trabajadores-rubro', 'empresas-total'], ['reactivacion-economica']],
        'puerto' => ['Puerto', ['puerto-toneladas'], ['borde-costero']],
        'educacion' => ['Educación', ['escolaridad', 'simce-2025', 'matricula'], []],
        'salud' => ['Salud', ['fecundidad', 'mortalidad'], []],
        'seguridad' => ['Seguridad', ['delitos-vida', 'violencia-intrafamiliar', 'delitos-dmcs'], ['espacio-publico']],
        'municipio' => ['Municipio y ciudadanía', ['municipio-ingresos', 'participacion-elecciones'], ['gestion-municipal']],
    ];

    public static function carpeta(): string
    {
        return resource_path('data/valparaiso');
    }

    /** @return Collection<string, array> todos los indicadores por clave */
    public static function todos(): Collection
    {
        $archivos = collect(File::glob(self::carpeta() . '/*.json'))->sort()->values();
        // La clave del caché cambia si se toca cualquier archivo: no hay que limpiarlo a mano
        $firma = md5($archivos->map(fn ($a) => $a . filemtime($a))->implode('|'));

        return collect(Cache::rememberForever("datos-valparaiso.{$firma}", fn () => $archivos
            ->map(fn ($archivo) => self::preparar(json_decode(File::get($archivo), true, flags: JSON_THROW_ON_ERROR)))
            ->keyBy('clave')
            ->all()
        ));
    }

    public static function indicador(string $clave): ?array
    {
        return self::todos()->get($clave);
    }

    /** @return Collection<int, array{clave: string, titulo: string, indicadores: Collection, temas: array}> */
    public static function secciones(): Collection
    {
        $todos = self::todos();

        return collect(self::SECCIONES)->map(fn ($s, $clave) => [
            'clave' => $clave,
            'titulo' => $s[0],
            'indicadores' => collect($s[1])->map(fn ($c) => $todos->get($c))->filter()->values(),
            'temas' => $s[2],
        ])->values();
    }

    /** Sección a la que pertenece un indicador */
    public static function seccionDe(string $clave): ?array
    {
        return self::secciones()->first(fn ($s) => $s['indicadores']->contains('clave', $clave));
    }

    /** Enlace propio de un indicador */
    public static function enlace(array $indicador): string
    {
        return route('datos.show', $indicador['clave']);
    }

    /** Último punto de la primera serie: [x, valor] */
    public static function ultimo(array $indicador, int $serie = 0): array
    {
        return last($indicador['series'][$serie]['puntos']);
    }

    /** Penúltimo punto de la primera serie: [x, valor] */
    public static function anterior(array $indicador, int $serie = 0): ?array
    {
        $puntos = $indicador['series'][$serie]['puntos'];

        return $puntos[count($puntos) - 2] ?? null;
    }

    /** Valor de la categoría $x en la serie $serie (barras) */
    public static function valor(array $indicador, string $x, int $serie = 0): ?float
    {
        $punto = collect($indicador['series'][$serie]['puntos'])->first(fn ($p) => (string) $p[0] === $x);

        return $punto[1] ?? null;
    }

    /** «284.938» con los decimales del indicador */
    public static function formato(array $indicador, float|int $valor): string
    {
        return ($valor < 0 ? '−' : '') . Grafico::numero(abs($valor), $indicador['decimales'] ?? 0);
    }

    /** CSV para descargar: una fila por punto */
    public static function csv(array $indicador): string
    {
        $salida = fopen('php://temp', 'r+');
        fputcsv($salida, ['serie', 'x', 'valor', 'unidad'], escape: '');
        foreach ($indicador['original'] as $serie) {
            foreach ($serie['puntos'] as [$x, $valor]) {
                fputcsv($salida, [$serie['nombre'], $x, $valor, $indicador['unidad']], escape: '');
            }
        }
        rewind($salida);

        return "\u{FEFF}" . stream_get_contents($salida); // BOM: Excel abre bien las tildes
    }

    /** Guarda las series tal como vienen (para el CSV) y, si pide `agrupar`, deja los N mayores y suma el resto */
    private static function preparar(array $indicador): array
    {
        $indicador['original'] = $indicador['series'];

        if ($n = $indicador['agrupar'] ?? null) {
            $indicador['series'] = array_map(function ($serie) use ($n) {
                $orden = collect($serie['puntos'])->sortByDesc(1)->values();
                $resto = $orden->slice($n)->sum(1);
                $serie['puntos'] = $orden->take($n)->when($resto > 0, fn ($c) => $c->push(['Otros rubros', $resto]))->all();

                return $serie;
            }, $indicador['series']);
        }

        return $indicador;
    }
}
