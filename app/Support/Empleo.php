<?php

namespace App\Support;

/**
 * Datos del explorador de empresas y trabajadores (/data-valparaiso/trabajo), armados desde los JSON de
 * Data Valparaíso (SII vía BCN): aquí no hay cifras, solo se ordenan. Cada JSON trae una serie por territorio y año
 * («Comuna de Valparaíso 2024», «Región de Valparaíso 2024», «País 2024»); las proporciones (cuánto pesa cada rubro)
 * las calcula el navegador (resources/js/datos/cuentas.js) y la página lo declara.
 */
class Empleo
{
    public const TERRITORIOS = ['comuna' => 'Comuna de Valparaíso', 'region' => 'Región de Valparaíso', 'pais' => 'País'];

    /** [por => [contar => clave del JSON]] */
    public const INDICADORES = [
        'rubro' => ['trabajadores' => 'rubros-trabajadores', 'empresas' => 'rubros-empresas'],
        'tamano' => ['trabajadores' => 'tamano-trabajadores', 'empresas' => 'tamano-empresas'],
    ];

    public static function explorador(): array
    {
        $anos = null;
        $vistas = [];
        foreach (self::INDICADORES as $por => $claves) {
            foreach ($claves as $contar => $clave) {
                $indicador = Datos::indicador($clave);
                $series = collect($indicador['original'])->keyBy('nombre');
                $anos ??= $series->keys()->map(fn ($n) => (int) substr($n, -4))->unique()->sort()->values()->all();

                $vistas[$por][$contar] = [
                    'categorias' => array_column($indicador['original'][0]['puntos'], 0),
                    'valores' => collect(self::TERRITORIOS)->map(fn ($nombre) => collect($anos)
                        ->mapWithKeys(fn ($ano) => [$ano => array_column($series["{$nombre} {$ano}"]['puntos'], 1)])
                        ->all())->all(),
                ];
            }
        }

        return ['anos' => $anos, 'territorios' => self::TERRITORIOS, 'vistas' => $vistas];
    }
}
