{{-- Título de una sección: filete negro, rótulo y enlace al resto --}}
@props(['titulo', 'enlace' => null, 'texto' => 'Ver todo', 'nivel' => 'h2'])

<div {{ $attributes->merge(['class' => 'mb-7 flex flex-wrap items-end justify-between gap-x-6 gap-y-2 border-t-2 border-tinta']) }}>
    <{{ $nivel }} class="rotulo !px-3 !py-2 !text-sm">{{ $titulo }}</{{ $nivel }}>
    @if ($enlace)
        <a href="{{ $enlace }}" class="py-2 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">{{ $texto }}</a>
    @endif
</div>
