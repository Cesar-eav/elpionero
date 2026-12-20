<?php

namespace App\Support;

/**
 * Datos del explorador del presupuesto municipal (/data-valparaiso/municipio), armados desde los JSON de
 * Data Valparaíso: aquí no hay cifras, solo se juntan por año. Los montos van como los publica SINIM, en miles de
 * pesos (M$); los cálculos declarados (pesos de un año, por habitante, «otros ingresos») los hace el navegador
 * (resources/js/datos/cuentas.js), con el IPC y la población que van en el mismo paquete.
 */
class Presupuesto
{
    public static function municipio(): array
    {
        $cifras = fn (string $clave, int $serie = 0) => Datos::cifras(Datos::indicador($clave), $serie);
        $nombre = fn (string $clave, int $serie) => Datos::indicador($clave)['series'][$serie]['nombre'];
        $serie = fn (string $clave, int $i, array $extra = []) => ['nombre' => $nombre($clave, $i), 'valores' => $cifras($clave, $i)] + $extra;

        $ingresos = 'municipio-ingresos-montos';
        $propios = Datos::indicador('municipio-ingresos-propios');
        $ipc = $cifras('ipc-anual');

        return [
            'anos' => array_keys($cifras($ingresos)),
            'base' => max(array_keys($ipc)),
            'ipc' => $ipc,
            'poblacion' => $cifras('poblacion-estimada'),
            'ingresos' => [
                'total' => $cifras($ingresos),
                'partes' => [
                    $serie($ingresos, 1, [
                        'clave' => 'propios',
                        'explica' => 'Lo que la Municipalidad recauda por sí misma, año a año. Aquí va solo su parte: otra parte de las contribuciones y de los permisos de circulación se va al Fondo Común Municipal.',
                        'desglose' => collect($propios['series'])->keys()->map(fn ($i) => $serie('municipio-ingresos-propios', $i))->all(),
                        'resto' => 'Otros ingresos propios (derechos, multas, concesiones y otros)',
                    ]),
                    $serie($ingresos, 2, [
                        'clave' => 'fcm',
                        'explica' => 'Lo que recibe del fondo con que las municipalidades del país se reparten parte de lo que recaudan.',
                        'aporta' => $serie('municipio-fcm', 1),
                    ]),
                    $serie($ingresos, 3, [
                        'clave' => 'transferencias',
                        'explica' => 'Dinero que llega de otros organismos públicos, por ejemplo para programas sociales.',
                    ]),
                ],
                'otros' => 'Venta de activos y otros ingresos que SINIM no desglosa: es la diferencia entre el total y las tres partes (cálculo de El Pionero).',
            ],
            'gastos' => [
                'total' => $cifras('municipio-balance', 1),
                'areas' => [
                    ...collect([1, 2])->map(fn ($i) => $serie('municipio-gastos-areas', $i))->all(),
                    ...collect(Datos::indicador('municipio-gastos-programas')['series'])->keys()->map(fn ($i) => $serie('municipio-gastos-programas', $i))->all(),
                ],
            ],
            'salud' => $serie('municipio-salud', 0),
        ];
    }
}
