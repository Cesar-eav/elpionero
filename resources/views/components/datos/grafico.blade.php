{{-- Un indicador completo: título (con enlace a su página, salvo en ella), gráfico según su tipo, tabla y fuente --}}
@props(['indicador', 'enlazar' => true, 'nivel' => 'h3'])

<article {{ $attributes->merge(['class' => 'border-t border-tinta pt-4']) }} id="{{ $indicador['clave'] }}">
    <{{ $nivel }} class="font-lectura text-2xl font-semibold leading-tight">
        @if ($enlazar)
            <a href="{{ App\Support\Datos::enlace($indicador) }}" class="enlace-titular">{{ $indicador['titulo'] }}</a>
        @else
            {{ $indicador['titulo'] }}
        @endif
    </{{ $nivel }}>
    @if ($indicador['tipo'] === 'lineas')
        <x-datos.lineas :indicador="$indicador" class="mt-4" />
    @else
        <x-datos.barras :indicador="$indicador" class="mt-4" />
    @endif
    <x-datos.fuente :indicador="$indicador" />
</article>
