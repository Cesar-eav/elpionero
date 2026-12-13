{{-- Vista previa: la columna se lee como en el sitio --}}
<x-panel :titulo="$articulo->titulo" :volver="['Volver a mis columnas', route('escribir.index')]">
    <x-slot:acciones>
        @include('escribir._estado')
        @if ($articulo->esEditablePorAutor())
            <a href="{{ route('escribir.edit', $articulo) }}" class="boton-linea">Editar</a>
        @endif
        @if ($articulo->estaPublicada())
            <a href="{{ $articulo->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a>
        @endif
    </x-slot:acciones>

    <article class="max-w-columna">
        <div class="flex items-center gap-4 border-b border-filete pb-4">
            @if ($firma = $articulo->firmas()[0] ?? null)
                <x-retrato :firma="$firma" class="h-16 w-14 text-xl" />
            @endif
            <div class="min-w-0">
                <p class="font-bold">{{ $firma ? 'Por ' . collect($articulo->firmas())->pluck('nombre')->join(', ', ' y ') : 'Sin firma' }}</p>
                <p class="menor !text-sm">Vista previa · {{ $articulo->revista->titulo ?? 'Tema libre' }}</p>
            </div>
        </div>

        @if ($articulo->resumen)
            <p class="mt-6 font-lectura text-xl leading-snug text-gris">{{ $articulo->resumen }}</p>
        @endif
        @if ($articulo->foto())
            <img src="{{ \App\Support\Imagen::url($articulo->foto(), 960) }}" alt="Portada" class="mt-6 max-h-[28rem] w-full bg-pliego object-contain">
        @endif

        <div class="lectura py-6">{!! \App\Support\Texto::parrafos($articulo->contenido) !!}</div>
    </article>
</x-panel>
