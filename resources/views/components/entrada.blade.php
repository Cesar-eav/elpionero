{{-- Pieza que no es columna en un listado: entrevista, editorial, nota o denuncia --}}
@props(['titulo', 'enlace', 'foto' => null, 'antetitulo' => null, 'extracto' => null, 'firma' => null, 'menor' => null, 'nivel' => 'h2'])

<article {{ $attributes->merge(['class' => 'relative']) }}>
    @if ($foto)
        <img src="{{ \App\Support\Imagen::url($foto, 480) }}" srcset="{{ \App\Support\Imagen::srcset($foto, 960) }}" sizes="(min-width: 1024px) 24rem, (min-width: 768px) 45vw, 92vw"
            alt="" loading="lazy" decoding="async" class="mb-4 aspect-[3/2] w-full bg-pliego object-cover">
    @endif
    @if ($antetitulo)
        <p class="antetitulo mb-1.5">{{ $antetitulo }}</p>
    @endif
    <{{ $nivel }} class="titular text-2xl !leading-[1.15]">
        <a href="{{ $enlace }}" class="enlace-titular enlace-estirado">{{ $titulo }}</a>
    </{{ $nivel }}>
    @if ($extracto)
        <p class="mt-2 text-[1.0625rem] leading-snug text-gris">{{ $extracto }}</p>
    @endif
    @if ($firma)
        <p class="mt-2.5 font-rotulo text-sm font-bold leading-snug">{{ $firma }}</p>
    @endif
    @if ($menor)
        <p class="menor mt-1">{{ $menor }}</p>
    @endif
</article>
