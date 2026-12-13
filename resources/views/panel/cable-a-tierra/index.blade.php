<x-panel titulo="Cable a Tierra">
    <x-slot:acciones><a href="{{ route('panel.cable-a-tierra.create') }}" class="boton-rojo">Nuevo Cable a Tierra</a></x-slot:acciones>

    <x-panel.filtros buscar="Buscar en título, autor, resumen y texto">
        <x-panel.selector nombre="estado" etiqueta="Estado" :valor="request('estado')" vacio="Todas" :opciones="['publicada' => 'Publicadas', 'sin_publicar' => 'Sin publicar']" />
    </x-panel.filtros>

    @if ($cables->isEmpty())
        <p class="text-gris">{{ request('q') || request('estado') ? 'Ninguna columna calza con esos filtros.' : 'Todavía no hay columnas de Cable a Tierra.' }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Columna</th><th scope="col" class="hidden sm:table-cell">Publicación</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($cables as $cable)
                        @php $fecha = \App\Support\Texto::fecha($cable->fecha_publicacion, 'D MMM YYYY'); @endphp
                        <tr>
                            <td class="[overflow-wrap:anywhere]">
                                <span class="font-bold">{{ $cable->titulo }}</span>
                                <span class="menor block">{{ $cable->autor ?: 'El Pionero de Valparaíso' }}{{ $cable->tema ? " · {$cable->tema->nombre}" : '' }}<span class="sm:hidden"> · {{ $fecha }}</span></span>
                                @unless ($cable->publicado)
                                    <span class="mt-1 block"><x-panel.estado valor="sin_publicar" /></span>
                                @endunless
                            </td>
                            <td class="hidden whitespace-nowrap sm:table-cell">{{ $fecha }}</td>
                            <td>
                                @include('panel._acciones', [
                                    'antes' => $cable->publicado ? null : ['Vista previa', route('panel.cable-a-tierra.show', $cable)],
                                    'editar' => route('panel.cable-a-tierra.edit', $cable),
                                    'ver' => $cable->publicado ? $cable->enlace() : null,
                                    'borrar' => route('panel.cable-a-tierra.destroy', $cable),
                                    'pregunta' => "¿Borrar «{$cable->titulo}»? No se puede deshacer.",
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $cables->links('components.paginacion') }}
    @endif
</x-panel>
