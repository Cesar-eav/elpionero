<x-panel titulo="Entrevistas">
    <x-slot:acciones><a href="{{ route('panel.entrevistas.create') }}" class="boton-rojo">Nueva entrevista</a></x-slot:acciones>

    <x-panel.filtros buscar="Buscar en título, entrevistado y texto" />

    @if ($entrevistas->isEmpty())
        <p class="text-gris">{{ request('q') ? 'Ninguna entrevista calza con esa búsqueda.' : 'Todavía no hay entrevistas.' }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Entrevista</th><th scope="col" class="hidden sm:table-cell">Publicación</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($entrevistas as $entrevista)
                        <tr>
                            <td class="[overflow-wrap:anywhere]">
                                <span class="font-bold">{{ $entrevista->titulo }}</span>
                                <span class="menor block">{{ $entrevista->entrevistado }}{{ $entrevista->cargo ? ", {$entrevista->cargo}" : '' }}</span>
                                <span class="menor block sm:hidden">{{ \App\Support\Texto::fecha($entrevista->fecha_publicacion, 'D MMM YYYY') }}</span>
                            </td>
                            <td class="hidden whitespace-nowrap sm:table-cell">{{ \App\Support\Texto::fecha($entrevista->fecha_publicacion, 'D MMM YYYY') }}</td>
                            <td>
                                @include('panel._acciones', [
                                    'editar' => route('panel.entrevistas.edit', $entrevista),
                                    'ver' => $entrevista->enlace(),
                                    'borrar' => route('panel.entrevistas.destroy', $entrevista),
                                    'pregunta' => "¿Borrar «{$entrevista->titulo}»? No se puede deshacer.",
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $entrevistas->links('components.paginacion') }}
    @endif
</x-panel>
