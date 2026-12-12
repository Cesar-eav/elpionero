{{-- Todas las columnas, o las de un tema. $tema es null en /columnas --}}
@php
    $titulo = $tema?->nombre ?? 'Columnas';
    $pagina = $columnas->currentPage();
    $descripcion = $tema
        ? ($tema->descripcion ?: "Columnas de opinión sobre {$tema->nombre} en Valparaíso.")
        : 'Todas las columnas de El Pionero: miradas diversas sobre los problemas de Valparaíso y cómo resolverlos.';
    $base = $tema?->enlace() ?? url('columnas');
@endphp

<x-sitio :titulo="$titulo . ($pagina > 1 ? ', página ' . $pagina : '')" :descripcion="$descripcion" :canonica="$pagina > 1 ? $base . '?page=' . $pagina : $base">
    <x-portadilla :titulo="$titulo" :rotulo="$tema ? 'Tema' : null">
        {{ $tema ? $tema->descripcion : 'Miradas diversas sobre lo que le pasa a Valparaíso y cómo se arregla.' }}
    </x-portadilla>

    <div class="marco mt-8">
        @if ($temas->isNotEmpty())
            @php $clase = 'flex min-h-[2.75rem] items-center border-2 px-4 py-1 font-rotulo text-sm font-bold transition-colors'; @endphp
            <nav aria-label="Filtrar por tema" class="-mx-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0">
                <ul class="flex w-max gap-2 sm:w-auto sm:flex-wrap">
                    <li><a href="{{ url('columnas') }}" @if (!$tema) aria-current="page" @endif class="{{ $clase }} {{ $tema ? 'border-filete hover:border-tinta' : 'border-tinta bg-tinta text-papel' }}">Todas</a></li>
                    @foreach ($temas as ['tema' => $t])
                        <li><a href="{{ $t->enlace() }}" @if ($tema?->is($t)) aria-current="page" @endif class="{{ $clase }} {{ $tema?->is($t) ? 'border-tinta bg-tinta text-papel' : 'border-filete hover:border-tinta' }}">{{ $t->nombre }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="mt-8 border-t-2 border-tinta pt-8">
            @if ($columnas->isNotEmpty())
                <div class="grid gap-x-8 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($columnas as $columna)
                        <x-tarjeta-columna :columna="$columna" :tema="!$tema" nivel="h2" extracto />
                    @endforeach
                </div>
                {{ $columnas->links('components.paginacion') }}
            @else
                <p class="text-xl">Todavía no hay columnas sobre este tema.</p>
            @endif
        </div>

        <aside class="mt-16 flex flex-col items-start gap-5 bg-tinta p-6 text-papel sm:p-10 md:flex-row md:items-center md:justify-between">
            <p class="titular text-2xl sm:text-3xl">¿Tienes algo que decir sobre Valparaíso?</p>
            <x-quiero-escribir />
        </aside>
    </div>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
