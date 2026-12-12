{{-- Portada de un número. Si falta la imagen, una portada tipográfica con los mismos elementos de la impresa --}}
@props(['revista', 'ancho' => 480, 'sizes' => '(min-width: 1024px) 18rem, 45vw', 'prioridad' => false])

@if ($revista->portada)
    <img src="{{ \App\Support\Imagen::url($revista->portada, $ancho) }}" srcset="{{ \App\Support\Imagen::srcset($revista->portada, 960) }}" sizes="{{ $sizes }}"
        alt="Portada de la revista {{ $revista->etiqueta() }}" @if ($prioridad) fetchpriority="high" @else loading="lazy" @endif
        {{ $attributes->merge(['class' => 'block w-full border border-filete bg-white']) }}>
@else
    <span {{ $attributes->merge(['class' => 'flex aspect-[11/13] w-full flex-col border border-filete bg-white']) }} role="img" aria-label="Revista {{ $revista->etiqueta() }}">
        <span class="border-b-4 border-rojo bg-tinta px-3 py-3 text-center font-gotica text-xl leading-none text-papel sm:text-2xl">El Pionero de Valparaíso</span>
        <span class="flex flex-1 flex-col justify-between p-4">
            <span class="titular text-xl !leading-tight sm:text-2xl">{{ $revista->titulo }}</span>
            <span class="menor">{{ $revista->etiqueta() }}</span>
        </span>
    </span>
@endif
