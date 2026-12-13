@php $clase = 'inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto'; @endphp

<x-panel :titulo="'Hola, ' . strtok($columnista->nombre, ' ')" intro="Escribe tus columnas, guárdalas como borrador y envíalas cuando estén listas.">
    <x-slot:acciones><a href="{{ route('escribir.create') }}" class="boton-rojo">Nueva columna</a></x-slot:acciones>

    @if ($convocatorias->isNotEmpty())
        <section class="mb-10">
            <x-encabezado titulo="Te invitamos a escribir para" class="!mb-4" />
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($convocatorias as $revista)
                    <div class="min-w-0 border-l-4 border-rojo bg-pliego p-5">
                        <h3 class="titular text-2xl [overflow-wrap:anywhere]">{{ $revista->titulo }}</h3>
                        @if ($revista->descripcion)
                            <p class="mt-2 leading-relaxed">{{ \App\Support\Texto::extracto($revista->descripcion, 300) }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-4">
                            <span class="menor">
                                {{ $revista->cierre_columnas ? 'Recibimos columnas hasta el ' . \App\Support\Texto::fecha($revista->cierre_columnas, 'D [de] MMMM') : 'Sin fecha de cierre' }}
                            </span>
                            <a href="{{ route('escribir.create', ['revista' => $revista->id]) }}" class="{{ $clase }}">Escribir para este número</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <x-encabezado titulo="Mis columnas" class="!mb-0" />

        @if ($columnas->isEmpty())
            <div class="py-8">
                <p class="font-lectura text-xl">Todavía no escribes ninguna columna.</p>
                <p class="mt-1 text-gris">Puedes escribir sobre el tema que quieras{{ $convocatorias->isNotEmpty() ? ' o para uno de los números de arriba' : '' }}.</p>
                <a href="{{ route('escribir.create') }}" class="boton-tinta mt-5">Escribir mi primera columna</a>
            </div>
        @else
            <ul>
                @foreach ($columnas as $articulo)
                    <li class="border-b border-filete py-4">
                        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                            <div class="min-w-0">
                                <a href="{{ $articulo->esEditablePorAutor() ? route('escribir.edit', $articulo) : route('escribir.show', $articulo) }}" class="titular enlace-titular text-xl [overflow-wrap:anywhere]">{{ $articulo->titulo }}</a>
                                <p class="menor mt-1">
                                    {{ $articulo->revista->titulo ?? 'Tema libre' }}
                                    · {{ $articulo->estado === \App\Models\Articulo::ENVIADA && $articulo->enviada_at ? 'enviada ' . $articulo->enviada_at->locale('es')->diffForHumans() : 'editada ' . $articulo->updated_at->locale('es')->diffForHumans() }}
                                </p>
                            </div>
                            @include('escribir._estado')
                        </div>

                        @if ($articulo->estado === \App\Models\Articulo::DEVUELTA && $articulo->nota_editor)
                            <div class="mt-3 border-l-4 border-rojo bg-pliego p-4">
                                <p class="font-bold">Comentarios del editor</p>
                                <p class="mt-1 whitespace-pre-line [overflow-wrap:anywhere]">{{ $articulo->nota_editor }}</p>
                            </div>
                        @endif

                        <div class="mt-1 flex flex-wrap items-center gap-x-5">
                            @if ($articulo->esEditablePorAutor())
                                <a href="{{ route('escribir.edit', $articulo) }}" class="{{ $clase }}">Editar</a>
                            @endif
                            <a href="{{ route('escribir.show', $articulo) }}" class="{{ $clase }}">Vista previa</a>
                            @if ($articulo->estaPublicada())
                                <a href="{{ $articulo->enlace() }}" target="_blank" rel="noopener" class="{{ $clase }}">Ver en el sitio</a>
                            @endif
                            @if ($articulo->estado === \App\Models\Articulo::BORRADOR)
                                <x-panel.borrar :accion="route('escribir.destroy', $articulo)" pregunta="¿Eliminar este borrador? No se puede deshacer.">Eliminar</x-panel.borrar>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-panel>
