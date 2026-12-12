{{-- Uso: $paginador->links('components.paginacion') --}}
@if ($paginator->hasPages())
    @php $clase = 'flex h-11 min-w-[2.75rem] items-center justify-center border-2 px-3 font-rotulo text-sm font-bold'; @endphp
    <nav aria-label="Páginas" class="mt-12 flex flex-wrap items-center gap-2 border-t-2 border-tinta pt-6">
        @if (!$paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $clase }} border-transparent underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Anteriores</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $clase }} border-transparent">…</span>
            @else
                @foreach ($element as $pagina => $enlace)
                    @if ($pagina === $paginator->currentPage())
                        <span aria-current="page" class="{{ $clase }} border-tinta bg-tinta text-papel">{{ $pagina }}</span>
                    @else
                        <a href="{{ $enlace }}" class="{{ $clase }} border-filete hover:border-tinta" aria-label="Página {{ $pagina }}">{{ $pagina }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $clase }} border-transparent underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Siguientes</a>
        @endif
    </nav>
@endif
