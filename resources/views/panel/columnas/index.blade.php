<x-panel titulo="Columnas">
    <x-slot:acciones><a href="{{ route('panel.columnas.create') }}" class="boton-rojo">Nueva columna</a></x-slot:acciones>

    @php $filtrando = collect(request()->only(['q', 'estado', 'revista_id', 'columnista_id']))->filter(fn ($v) => filled($v))->isNotEmpty(); @endphp

    @if ($porRevisar && request('estado') !== \App\Models\Articulo::ENVIADA)
        <a href="{{ route('panel.columnas.index', ['estado' => \App\Models\Articulo::ENVIADA]) }}" class="mb-6 flex min-h-[3.5rem] items-center justify-between gap-4 border-l-4 border-rojo bg-pliego px-4 py-3 font-bold hover:underline">
            <span>{{ $porRevisar === 1 ? 'Hay una columna esperando revisión' : "Hay {$porRevisar} columnas esperando revisión" }}</span>
            <span class="min-w-[2.75rem] bg-rojo px-3 py-1.5 text-center text-lg font-extrabold">{{ $porRevisar }}</span>
        </a>
    @endif

    <x-panel.filtros buscar="Buscar en título, texto y firma">
        <x-panel.selector nombre="estado" etiqueta="Estado" :valor="request('estado')" vacio="Todas, sin borradores"
            :opciones="['enviada' => 'Por revisar', 'aprobada' => 'Aprobadas', 'devuelta' => 'Devueltas', 'borrador' => 'Borradores']" />
        <x-panel.selector nombre="revista_id" etiqueta="Número" :opciones="$revistas" :valor="request('revista_id')" vacio="Todos" />
        <x-panel.selector nombre="columnista_id" etiqueta="Columnista" :opciones="$columnistas" :valor="request('columnista_id')" vacio="Todos" />
    </x-panel.filtros>

    @if ($columnas->isEmpty())
        <p class="text-gris">
            @if (request('estado') === \App\Models\Articulo::ENVIADA && ! $porRevisar)
                No hay columnas esperando revisión.
            @else
                {{ $filtrando ? 'Ninguna columna calza con esos filtros.' : 'Todavía no hay columnas.' }}
            @endif
        </p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col" class="pl-2">Columna</th><th scope="col" class="hidden md:table-cell">Fecha</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($columnas as $articulo)
                        @php
                            $enviada = $articulo->estado === \App\Models\Articulo::ENVIADA;
                            $fecha = \App\Support\Texto::fecha($enviada ? $articulo->enviada_at : $articulo->created_at, 'D MMM YYYY');
                        @endphp
                        <tr @class(['bg-pliego' => $enviada])>
                            <td class="pl-2 [overflow-wrap:anywhere]">
                                <span class="font-bold">{{ $articulo->titulo }}</span>
                                <span class="menor block">{{ collect($articulo->firmas())->pluck('nombre')->join(', ', ' y ') ?: 'Sin firma' }} · {{ $articulo->revista?->titulo ?? 'Tema libre' }}<span class="md:hidden"> · {{ $fecha }}</span></span>
                                <span class="mt-1 block">@include('panel.columnas._estado')</span>
                            </td>
                            <td class="hidden whitespace-nowrap md:table-cell">{{ $fecha }}</td>
                            <td>
                                @include('panel._acciones', [
                                    'antes' => [$enviada ? 'Revisar' : 'Leer', route('panel.columnas.show', $articulo)],
                                    'editar' => route('panel.columnas.edit', $articulo),
                                    'ver' => $articulo->estaPublicada() ? $articulo->enlace() : null,
                                    'borrar' => route('panel.columnas.destroy', $articulo),
                                    'pregunta' => "¿Borrar «{$articulo->titulo}»? No se puede deshacer.",
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $columnas->links('components.paginacion') }}
    @endif
</x-panel>
