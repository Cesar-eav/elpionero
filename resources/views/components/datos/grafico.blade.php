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
    @isset($indicador['subtitulo'])
        <p class="menor mt-1">{{ $indicador['subtitulo'] }}</p>
    @endisset
    @switch($indicador['tipo'])
        @case('lineas')
            <x-datos.lineas :indicador="$indicador" class="mt-4" />
            @break
        @case('barras')
            <x-datos.barras :indicador="$indicador" class="mt-4" />
            @break
        @default
            <x-datos.ficha :indicador="$indicador" class="mt-4" />
    @endswitch
    <x-datos.fuente :indicador="$indicador" />
</article>
