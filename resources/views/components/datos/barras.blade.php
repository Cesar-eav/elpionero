{{--
    Barras horizontales: una fila por categoría y, dentro, una barra por serie. Cada barra lleva su cifra y,
    si hay varias series, su nombre (el color no es lo único que las distingue). Admite negativos: el cero
    queda marcado con un filete. En una sola serie, la categoría «Comuna…» va destacada.
--}}
@props(['indicador'])

@php
    use App\Support\Datos;
    use App\Support\Grafico;

    $series = $indicador['series'];
    $varias = count($series) > 1;
    $colores = Grafico::colores(array_column($series, 'nombre'), $indicador['destacar'] ?? null);
    $categorias = collect($series[0]['puntos'])->pluck(0);
    $valores = collect($series)->flatMap(fn ($s) => array_column($s['puntos'], 1));
    $min = min(0, $valores->min());
    $max = max(0, $valores->max());
    $cero = Grafico::posicion(0, $min, $max);
    $color = function ($i, $categoria) use ($varias, $colores) {
        if ($varias) return $colores[$i];
        return str_starts_with($categoria, 'Comuna') ? Grafico::DESTACADO : Grafico::CONTEXTO[0];
    };
@endphp

<figure {{ $attributes->merge(['class' => 'grafico']) }}>
    @if ($varias)
        <x-datos.leyenda :series="$series" :colores="$colores" class="mb-4" />
    @endif

    <div class="mt-4 space-y-4" aria-hidden="true">
        @foreach ($categorias as $c => $categoria)
            <div>
                <p class="font-rotulo text-sm font-bold leading-snug">{{ $categoria }}</p>
                <div class="mt-1.5 space-y-0.5">
                    @foreach ($series as $i => $serie)
                        @php
                            $valor = $serie['puntos'][$c][1];
                            $desde = Grafico::posicion(min(0, $valor), $min, $max);
                            $hasta = Grafico::posicion(max(0, $valor), $min, $max);
                        @endphp
                        <div class="grid items-center gap-x-3 {{ $varias ? 'grid-cols-[3.75rem_1fr_auto] sm:grid-cols-[9.5rem_1fr_auto]' : 'grid-cols-[1fr_auto]' }}">
                            @if ($varias)
                                <span class="menor truncate">
                                    {{-- Un nombre largo («Comuna de Valparaíso 2024») no cabe: va el corto; la leyenda lleva el completo --}}
                                    @if (isset($serie['corto']) && mb_strlen($serie['nombre']) > 20){{ $serie['corto'] }}@elseif (isset($serie['corto']))<span class="sm:hidden">{{ $serie['corto'] }}</span><span class="hidden sm:inline">{{ $serie['nombre'] }}</span>@else{{ $serie['nombre'] }}@endif
                                </span>
                            @endif
                            <div class="relative {{ $varias ? 'h-4' : 'h-6' }}">
                                @if ($min < 0)
                                    <span class="absolute inset-y-[-0.25rem] border-l border-tinta" style="left: {{ $cero }}%"></span>
                                @endif
                                <span class="absolute inset-y-0" style="left: {{ $desde }}%; width: max({{ $hasta - $desde }}%, 2px); background: {{ $color($i, $categoria) }}"></span>
                            </div>
                            <span class="w-[4.5rem] text-right font-rotulo text-sm font-bold tabular-nums sm:w-28">
                                {{ Datos::formato($indicador, $valor) }}{{ str_starts_with($indicador['unidad'], '%') ? ' %' : '' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <x-datos.tabla :indicador="$indicador" />
</figure>
