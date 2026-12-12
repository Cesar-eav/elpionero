@php
    use App\Support\{Buscador, Texto};
    $chip = 'flex min-h-[2.75rem] items-center border-2 px-4 py-1.5 font-rotulo text-sm font-bold';
@endphp

<x-sitio :titulo="$consulta ? 'Buscar: ' . $consulta : 'Buscar'" no-indexar>
    <x-portadilla titulo="Buscar" />

    <div class="marco mt-6">
        <form action="{{ route('buscar') }}" method="GET" role="search" class="flex max-w-2xl">
            <label for="buscar-pagina" class="sr-only">Qué buscas</label>
            <input id="buscar-pagina" type="search" name="q" value="{{ $consulta }}" required maxlength="100" placeholder="Un tema, una persona, un barrio…" class="campo border-r-0">
            <button type="submit" class="boton-tinta shrink-0"><x-icono nombre="buscar" class="h-4 w-4" /> Buscar</button>
        </form>

        @if ($consulta !== '')
            <p class="mt-6 text-xl" role="status">
                @if ($total)
                    {{ $total }} {{ $total === 1 ? 'resultado' : 'resultados' }} para <strong class="font-semibold">«{{ $consulta }}»</strong>
                @else
                    No encontramos nada sobre <strong class="font-semibold">«{{ $consulta }}»</strong>. Prueba con menos palabras o recorre los temas.
                @endif
            </p>
        @endif

        @if ($totales->count() > 1)
            <nav aria-label="Filtrar resultados" class="mt-5">
                <ul class="flex flex-wrap gap-2">
                    <li><a href="{{ route('buscar', ['q' => $consulta]) }}" @if (!$tipo) aria-current="true" @endif class="{{ $chip }} {{ $tipo ? 'border-filete hover:border-tinta' : 'border-tinta bg-tinta text-papel' }}">Todo · {{ $total }}</a></li>
                    @foreach (Buscador::TIPOS as $clave => $nombre)
                        @if ($totales->get($clave))
                            <li><a href="{{ route('buscar', ['q' => $consulta, 'tipo' => $clave]) }}" @if ($tipo === $clave) aria-current="true" @endif class="{{ $chip }} {{ $tipo === $clave ? 'border-tinta bg-tinta text-papel' : 'border-filete hover:border-tinta' }}">{{ $nombre }} · {{ $totales->get($clave) }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($resultados->isNotEmpty())
            <ol class="mt-8 max-w-3xl divide-y divide-filete border-t-2 border-tinta">
                @foreach ($resultados as $r)
                    <li class="relative py-6">
                        <p class="antetitulo mb-1.5">{{ $r['rotulo'] }}</p>
                        <h2 class="titular text-2xl !leading-[1.15]"><a href="{{ $r['enlace'] }}" class="enlace-titular enlace-estirado">{{ $r['titulo'] }}</a></h2>
                        <p class="mt-2 text-[1.0625rem] leading-snug text-gris">{{ $r['extracto'] }}</p>
                        <p class="menor mt-2">@if ($r['firma']) <strong class="font-bold text-tinta">{{ $r['firma'] }}</strong> · @endif {{ Texto::fecha($r['fecha'], 'D MMM YYYY') }}</p>
                    </li>
                @endforeach
            </ol>
            {{ $resultados->links('components.paginacion') }}
        @endif

        @if ($temas->isNotEmpty())
            <section class="mt-12">
                <x-encabezado titulo="Temas" />
                <ul class="flex flex-wrap gap-2">
                    @foreach ($temas as ['tema' => $tema, 'total' => $cantidad])
                        <li><a href="{{ $tema->enlace() }}" class="{{ $chip }} border-filete hover:border-tinta">{{ $tema->nombre }} · {{ $cantidad }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-sitio>
