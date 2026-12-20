{{-- Cifra grande de la portada: rótulo, número, unidad y una línea de contexto --}}
@props(['rotulo', 'valor', 'unidad' => null, 'contexto' => null, 'enlace' => null])

<div {{ $attributes->merge(['class' => 'border-t-2 border-tinta pt-3']) }}>
    <p class="antetitulo">{{ $rotulo }}</p>
    <p class="mt-2 font-lectura text-5xl font-semibold leading-none tracking-tight tabular-nums">{{ $valor }}@if ($unidad)<span class="ml-1 font-rotulo text-lg font-bold">{{ $unidad }}</span>@endif</p>
    @if ($contexto)
        <p class="menor mt-2">{{ $contexto }}</p>
    @endif
    @if ($enlace)
        <a href="{{ $enlace }}" class="mt-2 inline-block py-1 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Ver el detalle</a>
    @endif
</div>
