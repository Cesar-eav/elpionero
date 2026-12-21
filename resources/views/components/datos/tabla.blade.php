{{-- Los datos del gráfico en tabla (para lectores de pantalla y para quien quiera ver las cifras) y el CSV.
     Una fila por año o categoría; si una serie no tiene ese punto, la celda queda con «—». --}}
@props(['indicador'])

@php
    $series = $indicador['series'];
    $filas = collect($series)->flatMap(fn ($s) => array_column($s['puntos'], 0))->unique()->values();
    // Los años van en orden; los períodos de texto («ago.-oct. 2025»), como vienen
    if ($indicador['tipo'] === 'lineas' && $filas->every(fn ($x) => is_numeric($x))) {
        $filas = $filas->sort()->values();
    }
    $valores = collect($series)->map(fn ($s) => collect($s['puntos'])->mapWithKeys(fn ($p) => [(string) $p[0] => $p[1]]));
@endphp

<details class="mt-6 border-t border-filete pt-3">
    <summary class="cursor-pointer py-1 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4">Ver los datos</summary>
    <div class="mt-3 overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">{{ $indicador['titulo'] }} ({{ $indicador['unidad'] }})</caption>
            <thead>
                <tr>
                    <th scope="col"></th>
                    @foreach ($series as $serie)
                        <th scope="col" class="text-right">{{ $serie['nombre'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $fila)
                    <tr>
                        <th scope="row" class="!whitespace-normal !border-b !border-filete !font-normal !text-tinta">{{ $fila }}</th>
                        @foreach ($valores as $serie)
                            <td class="text-right tabular-nums">{{ $serie->has((string) $fila) ? App\Support\Datos::formato($indicador, $serie[(string) $fila]) : '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="menor mt-3">Unidad: {{ $indicador['unidad'] }}.@isset($indicador['unidad_fuente']) El CSV las trae en {{ $indicador['unidad_fuente'] }}, como la fuente.@endisset <a href="{{ route('datos.csv', $indicador['clave']) }}" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">Descargar CSV</a></p>
</details>
