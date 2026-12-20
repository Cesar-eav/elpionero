{{-- Ficha: datos sueltos que no son una serie (un año, un número), en una tabla de dos columnas, y su CSV --}}
@props(['indicador'])

<div {{ $attributes }}>
    <table class="tabla">
        <caption class="sr-only">{{ $indicador['titulo'] }}</caption>
        <tbody>
            @foreach ($indicador['filas'] as [$dato, $valor])
                <tr>
                    <th scope="row" class="!whitespace-normal !border-b !border-filete !font-normal !text-tinta">{{ $dato }}</th>
                    <td class="text-right font-lectura text-2xl font-semibold tabular-nums">{{ $valor }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="menor mt-3"><a href="{{ route('datos.csv', $indicador['clave']) }}" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">Descargar CSV</a></p>
</div>
