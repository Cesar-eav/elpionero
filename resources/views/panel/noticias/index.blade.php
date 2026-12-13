<x-panel titulo="Noticias">
    <x-slot:acciones><a href="{{ route('panel.noticias.create') }}" class="boton-rojo">Nueva noticia</a></x-slot:acciones>

    <x-panel.filtros buscar="Buscar en título y texto" />

    @if ($noticias->isEmpty())
        <p class="text-gris">{{ request('q') ? 'Ninguna noticia calza con esa búsqueda.' : 'Todavía no hay noticias.' }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Título</th><th scope="col" class="hidden sm:table-cell">Publicación</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($noticias as $noticia)
                        <tr>
                            <td class="[overflow-wrap:anywhere]">
                                <span class="font-bold">{{ $noticia->titulo }}</span>
                                <span class="menor block sm:hidden">{{ \App\Support\Texto::fecha($noticia->fecha_publicacion, 'D MMM YYYY') }}</span>
                            </td>
                            <td class="hidden whitespace-nowrap sm:table-cell">{{ \App\Support\Texto::fecha($noticia->fecha_publicacion, 'D MMM YYYY') }}</td>
                            <td>
                                @include('panel._acciones', [
                                    'editar' => route('panel.noticias.edit', $noticia),
                                    'ver' => $noticia->enlace(),
                                    'borrar' => route('panel.noticias.destroy', $noticia),
                                    'pregunta' => "¿Borrar «{$noticia->titulo}»? No se puede deshacer.",
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $noticias->links('components.paginacion') }}
    @endif
</x-panel>
