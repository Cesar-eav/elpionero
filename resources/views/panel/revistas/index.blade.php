<x-panel titulo="Revistas">
    <x-slot:acciones><a href="{{ route('panel.revistas.create') }}" class="boton-rojo">Nueva revista</a></x-slot:acciones>

    <x-panel.filtros buscar="Buscar en título y descripción" />

    @if ($revistas->isEmpty())
        <p class="text-gris">{{ request('q') ? 'Ninguna revista calza con esa búsqueda.' : 'Todavía no hay revistas.' }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Número</th><th scope="col" class="hidden sm:table-cell">Estado</th><th scope="col" class="hidden md:table-cell">Columnas</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($revistas as $revista)
                        @php
                            $borra = collect([
                                $revista->todas_count ? ($revista->todas_count === 1 ? 'su columna' : "sus {$revista->todas_count} columnas") : null,
                                $revista->editorial_count ? ($revista->editorial_count === 1 ? 'su editorial' : "sus {$revista->editorial_count} editoriales") : null,
                            ])->filter()->implode(' y ');
                        @endphp
                        <tr>
                            <td class="[overflow-wrap:anywhere]">
                                <span class="menor block">{{ $revista->etiqueta() }}</span>
                                <span class="font-bold">{{ $revista->titulo }}</span>
                                <span class="mt-1 block sm:hidden"><x-panel.estado :valor="$revista->publicada ? 'publicada' : 'sin_publicar'" /></span>
                            </td>
                            <td class="hidden sm:table-cell">
                                <x-panel.estado :valor="$revista->publicada ? 'publicada' : 'sin_publicar'" />
                                @if (! $revista->publicada && $revista->cierre_columnas)
                                    <span class="menor mt-1 block">Cierre: {{ \App\Support\Texto::fecha($revista->cierre_columnas, 'D MMM YYYY') }}</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap md:table-cell">
                                @if ($revista->articulos_count)
                                    <a href="{{ route('panel.columnas.index', ['revista_id' => $revista->id]) }}" class="font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">{{ $revista->articulos_count }} {{ $revista->articulos_count === 1 ? 'columna' : 'columnas' }}</a>
                                @else
                                    Sin columnas
                                @endif
                                @if ($revista->convocados_count)
                                    <span class="menor block">{{ $revista->convocados_count }} {{ $revista->convocados_count === 1 ? 'convocado' : 'convocados' }}</span>
                                @endif
                            </td>
                            <td>
                                @include('panel._acciones', [
                                    'editar' => route('panel.revistas.edit', $revista),
                                    'ver' => $revista->publicada ? $revista->enlace() : null,
                                    'borrar' => route('panel.revistas.destroy', $revista),
                                    'pregunta' => "¿Borrar «{$revista->titulo}»?" . ($borra ? " También se borran {$borra}." : '') . ' No se puede deshacer.',
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $revistas->links('components.paginacion') }}
    @endif
</x-panel>
