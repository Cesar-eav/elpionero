<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Data Valparaíso: los indicadores viven en resources/data/valparaiso/{clave}.json, uno por archivo, con su
 * fuente y la fecha de consulta. Se versionan con el código: para corregir un dato se edita el JSON.
 *
 * Formato: clave, titulo, subtitulo, tipo (lineas | barras | ficha), unidad, decimales, origen, fuentes [{nombre, url}],
 * consultado (AAAA-MM-DD), nota, agrupar (barras: deja los N mayores y suma el resto) y
 * series [{nombre, puntos: [[x, valor], ...]}]; la ficha lleva filas [[etiqueta, valor], ...] en vez de series.
 * `dividir` + `unidad_fuente`: el JSON guarda la cifra como la publica la fuente (p. ej. miles de pesos) y se
 * muestra dividida (millones); el CSV la entrega tal cual. `en_grafico`: nombres de las series que se dibujan.
 */
class Datos
{
    /**
     * Secciones de la página, en orden: clave => [título, indicadores, temas de la revista, indicadores que solo van
     * en su vista propia]. El texto de cada una va en resources/views/datos/secciones/{clave}.blade.php y, si la
     * sección tiene vista propia (/data-valparaiso/{clave}), esta va en resources/views/datos/paginas/{clave}.blade.php.
     */
    public const SECCIONES = [
        'poblacion' => ['Población', ['poblacion-historica', 'poblacion-variacion', 'poblacion-edades', 'poblacion-rasgos'], ['patrimonio']],
        'pobreza' => ['Pobreza', ['pobreza-casen', 'pobreza-actual', 'pobreza-serie', 'pobreza-largo-plazo'], []],
        'trabajo' => ['Trabajo y empresas', ['desocupacion', 'desocupacion-mensual', 'informalidad', 'trabajadores-total', 'trabajadores-rubro', 'empresas-total'], ['reactivacion-economica'], [
            'rubros-trabajadores', 'rubros-empresas', 'tamano-trabajadores', 'tamano-empresas',
        ]],
        'puerto' => ['Puerto', ['puerto-toneladas'], ['borde-costero']],
        'educacion' => ['Educación', ['escolaridad', 'simce-2025', 'matricula'], []],
        'salud' => ['Salud', ['fecundidad', 'mortalidad'], []],
        'seguridad' => ['Seguridad', ['delitos-vida', 'violencia-intrafamiliar', 'delitos-dmcs'], ['espacio-publico']],
        'municipio' => ['Municipio y ciudadanía', ['municipio-balance', 'municipio-ingresos-montos', 'municipio-ingresos', 'participacion-elecciones'], ['gestion-municipal'], [
            'municipio-ingresos-propios', 'municipio-fcm', 'municipio-gastos-areas', 'municipio-gastos-programas', 'municipio-salud',
            'municipio-por-habitante', 'municipio-comparacion', 'municipio-comparacion-habitante', 'municipio-comparacion-montos',
            'municipio-planificacion', 'poblacion-estimada', 'ipc-anual',
        ]],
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

    /**
     * `indicadores`: los de la página general; `todos`: además, los que solo van en la vista propia.
     *
     * @return Collection<int, array{clave: string, titulo: string, indicadores: Collection, todos: Collection, temas: array}>
     */
    public static function secciones(): Collection
    {
        $todos = self::todos();
        $buscar = fn (array $claves) => collect($claves)->map(fn ($c) => $todos->get($c))->filter()->values();

        return collect(self::SECCIONES)->map(fn ($s, $clave) => [
            'clave' => $clave,
            'titulo' => $s[0],
            'indicadores' => $buscar($s[1]),
            'todos' => $buscar([...$s[1], ...($s[3] ?? [])]),
            'temas' => $s[2],
        ])->values();
    }

    public static function seccion(string $clave): ?array
    {
        return self::secciones()->firstWhere('clave', $clave);
    }

    /** Sección a la que pertenece un indicador */
    public static function seccionDe(string $clave): ?array
    {
        return self::secciones()->first(fn ($s) => $s['todos']->contains('clave', $clave));
    }

    /** ¿La sección tiene vista propia (datos/paginas/{clave})? */
    public static function tienePagina(string $seccion): bool
    {
        return array_key_exists($seccion, self::SECCIONES) && view()->exists("datos.paginas.{$seccion}");
    }

    /** Enlace a una sección: su vista propia o, si no tiene, su lugar en la página general */
    public static function enlaceSeccion(string $seccion): string
    {
        return self::tienePagina($seccion) ? route('datos.show', $seccion) : route('datos.index') . "#{$seccion}";
    }

    /** Puntos de la serie tal como los publica la fuente (sin `dividir` ni `agrupar`), por x */
    public static function cifras(array $indicador, int $serie = 0): array
    {
        return collect($indicador['original'][$serie]['puntos'])->mapWithKeys(fn ($p) => [$p[0] => $p[1]])->all();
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

    /** CSV para descargar: una fila por punto (en la ficha, una por fila), con la cifra como la da la fuente */
    public static function csv(array $indicador): string
    {
        $salida = fopen('php://temp', 'r+');
        if ($indicador['tipo'] === 'ficha') {
            fputcsv($salida, ['dato', 'valor'], escape: '');
            foreach ($indicador['filas'] as $fila) {
                fputcsv($salida, $fila, escape: '');
            }
        } else {
            $unidad = $indicador['unidad_fuente'] ?? $indicador['unidad'];
            fputcsv($salida, ['serie', 'x', 'valor', 'unidad'], escape: '');
            foreach ($indicador['original'] as $serie) {
                foreach ($serie['puntos'] as [$x, $valor]) {
                    fputcsv($salida, [$serie['nombre'], $x, $valor, $unidad], escape: '');
                }
            }
        }
        rewind($salida);

        return "\u{FEFF}" . stream_get_contents($salida); // BOM: Excel abre bien las tildes
    }

    /**
     * Guarda las series tal como vienen (para el CSV); si pide `dividir`, las pasa a la unidad que se muestra, y si
     * pide `agrupar`, deja los N mayores y suma el resto.
     */
    private static function preparar(array $indicador): array
    {
        $indicador['series'] ??= [];
        $indicador['original'] = $indicador['series'];

        // `en_grafico`: el gráfico y su tabla muestran solo esas series (el CSV y los exploradores usan todas)
        if ($nombres = $indicador['en_grafico'] ?? null) {
            $indicador['series'] = array_values(array_filter($indicador['series'], fn ($s) => in_array($s['nombre'], $nombres, true)));
        }

        if ($divisor = $indicador['dividir'] ?? null) {
            $indicador['series'] = array_map(function ($serie) use ($divisor) {
                $serie['puntos'] = array_map(fn ($p) => [$p[0], $p[1] / $divisor], $serie['puntos']);

                return $serie;
            }, $indicador['series']);
        }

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
