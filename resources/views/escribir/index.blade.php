@extends('escribir.layout')

@section('titulo', 'Mis columnas')

@section('contenido')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="font-serif text-3xl font-bold">Hola, {{ strtok($columnista->nombre, ' ') }}</h1>
            <p class="text-gray-600 mt-1">Escribe tus columnas, guárdalas como borrador y envíalas cuando estén listas.</p>
        </div>
        <a href="{{ route('escribir.create') }}" class="inline-flex items-center gap-2 bg-[#fc5648] hover:bg-[#d94439] text-white font-semibold px-5 py-2.5 rounded-lg shadow transition-colors">
            + Nueva columna
        </a>
    </div>

    @if ($convocatorias->isNotEmpty())
        <section class="mb-10">
            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-3">Te invitamos a escribir para</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($convocatorias as $revista)
                    <div class="rounded-xl border-l-4 border-[#eba81d] bg-white p-5 shadow-sm">
                        <h3 class="font-serif text-xl font-bold">{{ $revista->titulo }}</h3>
                        @if ($revista->descripcion)
                            <p class="mt-2 text-gray-700 text-sm leading-relaxed">{{ \Illuminate\Support\Str::limit(strip_tags($revista->descripcion), 300) }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-sm text-gray-500">
                                @if ($revista->cierre_columnas)
                                    Recibimos columnas hasta el {{ $revista->cierre_columnas->locale('es')->isoFormat('D [de] MMMM') }}
                                @else
                                    Sin fecha de cierre
                                @endif
                            </span>
                            <a href="{{ route('escribir.create', ['revista' => $revista->id]) }}" class="text-sm font-semibold text-[#d94439] hover:underline">Escribir para este número →</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-3">Mis columnas</h2>

        @if ($columnas->isEmpty())
            <div class="rounded-xl border-2 border-dashed border-gray-300 bg-white p-10 text-center">
                <p class="text-lg font-serif">Todavía no escribes ninguna columna.</p>
                <p class="mt-1 text-gray-600">Puedes escribir sobre el tema que quieras{{ $convocatorias->isNotEmpty() ? ' o para uno de los números de arriba' : '' }}.</p>
                <a href="{{ route('escribir.create') }}" class="mt-5 inline-block bg-[#fc5648] hover:bg-[#d94439] text-white font-semibold px-5 py-2.5 rounded-lg">Escribir mi primera columna</a>
            </div>
        @else
            <ul class="divide-y divide-gray-200 rounded-xl bg-white shadow-sm">
                @foreach ($columnas as $articulo)
                    <li class="p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ $articulo->esEditablePorAutor() ? route('escribir.edit', $articulo) : route('escribir.show', $articulo) }}" class="font-serif text-lg font-bold hover:text-[#d94439]">{{ $articulo->titulo }}</a>
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $articulo->revista->titulo ?? 'Tema libre' }}
                                    · {{ $articulo->estado === 'enviada' && $articulo->enviada_at ? 'enviada ' . $articulo->enviada_at->locale('es')->diffForHumans() : 'editada ' . $articulo->updated_at->locale('es')->diffForHumans() }}
                                </p>
                            </div>
                            @include('escribir._estado')
                        </div>

                        @if ($articulo->estado === 'devuelta' && $articulo->nota_editor)
                            <div class="mt-3 rounded-lg border-l-4 border-[#eba81d] bg-[#fdf3e1] px-4 py-3 text-sm whitespace-pre-line"><strong>Comentarios del editor:</strong>
{{ $articulo->nota_editor }}</div>
                        @endif

                        <div class="mt-3 flex flex-wrap gap-4 text-sm">
                            @if ($articulo->esEditablePorAutor())
                                <a href="{{ route('escribir.edit', $articulo) }}" class="font-semibold text-[#d94439] hover:underline">Editar</a>
                            @endif
                            <a href="{{ route('escribir.show', $articulo) }}" class="text-gray-600 hover:underline">Vista previa</a>
                            @if ($articulo->estado === 'aprobada' && (! $articulo->revista_id || $articulo->revista?->publicada))
                                <a href="{{ route('inicio.articulo', $articulo->slug) }}" target="_blank" rel="noopener" class="text-gray-600 hover:underline">Ver en el sitio</a>
                            @endif
                            @if ($articulo->estado === 'borrador')
                                <form method="POST" action="{{ route('escribir.destroy', $articulo) }}" onsubmit="return confirm('¿Eliminar este borrador? No se puede deshacer.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-red-600">Eliminar</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
