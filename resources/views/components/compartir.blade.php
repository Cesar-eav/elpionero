@props(['titulo', 'enlace'])

@php
    $texto = rawurlencode($titulo);
    $url = rawurlencode($enlace);
    $destinos = [
        'whatsapp' => ['WhatsApp', 'https://wa.me/?text=' . rawurlencode("{$titulo} {$enlace}")],
        'facebook' => ['Facebook', "https://www.facebook.com/sharer/sharer.php?u={$url}"],
        'x' => ['X', "https://x.com/intent/post?text={$texto}&url={$url}"],
    ];
    $clase = 'flex h-11 items-center justify-center border border-filete transition-colors hover:border-tinta hover:bg-tinta hover:text-papel';
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
    @foreach ($destinos as $icono => [$nombre, $destino])
        <a href="{{ $destino }}" target="_blank" rel="noopener" class="{{ $clase }} w-11"><x-icono :nombre="$icono" /><span class="sr-only">Compartir en {{ $nombre }}</span></a>
    @endforeach
    <button type="button" data-copiar="{{ $enlace }}" class="{{ $clase }} gap-2 px-3 font-rotulo text-sm font-semibold">
        <x-icono nombre="enlace" class="h-4 w-4" /><span data-texto aria-live="polite">Copiar enlace</span>
    </button>
</div>
