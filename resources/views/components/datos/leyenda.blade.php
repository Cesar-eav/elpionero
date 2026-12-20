{{-- Leyenda de un gráfico con dos o más series: muestra de color y nombre --}}
@props(['series', 'colores'])

<ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-x-5 gap-y-1 font-rotulo text-sm']) }} aria-hidden="true">
    @foreach ($series as $i => $serie)
        <li class="flex items-center gap-2">
            <span class="inline-block h-3 w-3" style="background: {{ $colores[$i] }}"></span>
            {{ $serie['nombre'] }}
        </li>
    @endforeach
</ul>
