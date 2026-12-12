{{-- Título de una página de listado --}}
@props(['titulo', 'rotulo' => null])

<header class="marco pt-10 md:pt-14">
    @if ($rotulo)
        <p class="rotulo mb-4">{{ $rotulo }}</p>
    @endif
    <h1 class="titular text-[2.5rem] sm:text-6xl">{{ $titulo }}</h1>
    @if ($slot->isNotEmpty())
        <div class="mt-4 max-w-2xl text-xl leading-snug text-gris">{{ $slot }}</div>
    @endif
</header>
