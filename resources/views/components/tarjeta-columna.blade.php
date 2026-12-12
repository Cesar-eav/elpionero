{{--
    Una columna en un listado: retrato en blanco y negro, firma y titular. Sirve para Articulo y CableATierra.
    Si quien firma no tiene retrato, se usa la foto de la columna (en color).
--}}
@props(['columna', 'extracto' => false, 'tema' => true, 'nivel' => 'h3'])

@php
    $firmas = $columna->firmas();
    $autor = $firmas[0] ?? ['nombre' => '', 'foto' => null, 'oficio' => null];
    $temaColumna = $tema ? $columna->temaEfectivo() : null;
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex gap-4']) }}>
    @if (!$autor['foto'] && $columna->foto())
        <img src="{{ \App\Support\Imagen::url($columna->foto(), 160) }}" alt="" loading="lazy" decoding="async" class="h-28 w-[5.5rem] shrink-0 bg-pliego object-cover">
    @else
        <x-retrato :firma="$autor" class="h-28 w-[5.5rem] text-3xl" />
    @endif

    <div class="min-w-0 flex-1">
        @if ($temaColumna)
            <p class="antetitulo mb-1">{{ $temaColumna->nombre }}</p>
        @endif
        <{{ $nivel }} class="titular text-[1.3125rem] !leading-[1.15]">
            <a href="{{ $columna->enlace() }}" class="enlace-titular enlace-estirado">{{ $columna->titulo }}</a>
        </{{ $nivel }}>
        @if ($extracto)
            <p class="mt-2 text-[1.0625rem] leading-snug text-gris">{{ $columna->extracto(130) }}</p>
        @endif
        <p class="mt-2 font-rotulo text-sm font-bold leading-snug">{{ collect($firmas)->pluck('nombre')->join(', ', ' y ') }}</p>
        <p class="menor mt-0.5">{{ \App\Support\Texto::fecha($columna->fecha(), 'D MMM YYYY') }} · {{ $columna->minutosLectura() }} min</p>
    </div>
</article>
