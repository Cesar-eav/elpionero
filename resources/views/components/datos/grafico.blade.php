{{-- Un indicador completo: título, gráfico según su tipo, tabla y fuente --}}
@props(['indicador'])

<article {{ $attributes->merge(['class' => 'border-t border-tinta pt-4']) }} id="{{ $indicador['clave'] }}">
    <h3 class="font-lectura text-2xl font-semibold leading-tight">{{ $indicador['titulo'] }}</h3>
    @if ($indicador['tipo'] === 'lineas')
        <x-datos.lineas :indicador="$indicador" class="mt-4" />
    @else
        <x-datos.barras :indicador="$indicador" class="mt-4" />
    @endif
    <x-datos.fuente :indicador="$indicador" />
</article>
