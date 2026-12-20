{{--
    Gráfico de líneas (series en el tiempo). La línea es un SVG que se estira (100 × 100); los puntos, las cifras
    y los ejes son HTML encima, para que el texto no se achique en el teléfono. Con pocos puntos, todos llevan
    su cifra; con muchos, solo el primero y el último (el resto, al pasar el cursor y en la tabla). Las series pueden tener años distintos.
--}}
@props(['indicador'])

@php
    use App\Support\Grafico;

    $series = $indicador['series'];
    $colores = Grafico::colores(array_column($series, 'nombre'));
    $todos = collect($series)->flatMap(fn ($s) => $s['puntos']);
    $xMin = $todos->min(0);
    $xMax = $todos->max(0);
    $marcas = Grafico::ejeLineas($todos->pluck(1)->all());
    $yMin = $marcas[0];
    $yMax = end($marcas);
    $anos = $todos->pluck(0)->unique()->sort()->values();
    // Con muchos años, el eje muestra uno de cada tantos (siempre el primero y el último)
    $salto = (int) ceil($anos->count() / 7);
    $anos = $anos->filter(fn ($a, $i) => $i % $salto === 0 || $i === $anos->count() - 1)->values();
    // Margen a los lados para que la primera y la última cifra no se corten
    $x = fn ($v) => 12 + Grafico::posicion($v, $xMin, $xMax) * 0.76;
    $y = fn ($v) => 100 - Grafico::posicion($v, $yMin, $yMax);
    $etiquetarTodos = $todos->count() / count($series) <= 6;
@endphp

<figure {{ $attributes->merge(['class' => 'grafico']) }}>
    @if (count($series) > 1)
        <x-datos.leyenda :series="$series" :colores="$colores" />
    @endif

    <div class="relative ml-16 mr-2 mt-8 h-56 sm:h-64" aria-hidden="true">
        @foreach ($marcas as $marca)
            <div class="absolute inset-x-0 border-t {{ $loop->first ? 'border-tinta' : 'border-filete' }}" style="top: {{ $y($marca) }}%">
                <span class="menor absolute -left-16 w-14 -translate-y-1/2 whitespace-nowrap text-right tabular-nums">{{ Grafico::corto($marca) }}</span>
            </div>
        @endforeach

        <svg class="absolute inset-0 h-full w-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none">
            @foreach ($series as $i => $serie)
                <polyline fill="none" stroke="{{ $colores[$i] }}" stroke-width="2.5" vector-effect="non-scaling-stroke"
                    @if ($colores[$i] !== Grafico::DESTACADO) stroke-dasharray="6 4" @endif
                    points="{{ collect($serie['puntos'])->map(fn ($p) => $x($p[0]) . ',' . $y($p[1]))->implode(' ') }}" />
            @endforeach
        </svg>

        @foreach ($series as $i => $serie)
            @foreach ($serie['puntos'] as [$ano, $valor])
                @php
                    // Con pocos puntos van todas las cifras; con muchos, solo la primera y la última del gráfico
                    $rotular = $etiquetarTodos || ($loop->parent->first && $loop->first) || ($loop->parent->last && $loop->last);
                    $cifra = App\Support\Datos::formato($indicador, $valor);
                @endphp
                <span class="group absolute flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center" style="left: {{ $x($ano) }}%; top: {{ $y($valor) }}%">
                    <span class="h-2.5 w-2.5 outline outline-2 outline-papel" style="background: {{ $colores[$i] }}"></span>
                    @unless ($rotular)
                        {{-- Detalle al pasar el cursor --}}
                        <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap bg-tinta px-2 py-1 font-rotulo text-xs font-bold text-papel group-hover:block">{{ $ano }}: {{ $cifra }}</span>
                    @endunless
                </span>
                @if ($rotular)
                    <span class="absolute z-[5] -translate-x-1/2 whitespace-nowrap bg-papel px-1 font-rotulo text-sm font-bold tabular-nums {{ $colores[$i] === Grafico::DESTACADO ? 'text-rojo-texto' : 'text-tinta' }}"
                        style="left: {{ $x($ano) }}%; top: calc({{ $y($valor) }}% - 1.9rem)">{{ $cifra }}</span>
                @endif
            @endforeach
        @endforeach

        @foreach ($anos as $ano)
            <span class="menor absolute top-full mt-2 -translate-x-1/2 tabular-nums" style="left: {{ $x($ano) }}%">{{ $ano }}</span>
        @endforeach
    </div>
    <div class="h-8"></div>

    <x-datos.tabla :indicador="$indicador" />
</figure>
