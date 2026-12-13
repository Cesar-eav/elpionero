<x-panel titulo="Editoriales">
    <x-slot:acciones><a href="{{ route('panel.editoriales.create') }}" class="boton-rojo">Nueva editorial</a></x-slot:acciones>

    <x-panel.filtros buscar="Buscar en título y texto">
        <x-panel.selector nombre="revista_id" etiqueta="Número" :opciones="$revistas" :valor="request('revista_id')" vacio="Todos" />
    </x-panel.filtros>

    @if ($editoriales->isEmpty())
        <p class="text-gris">{{ request('q') || request('revista_id') ? 'Ninguna editorial calza con esos filtros.' : 'Todavía no hay editoriales.' }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Editorial</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($editoriales as $editorial)
                        @php $visible = ! $editorial->revista || $editorial->revista->publicada; @endphp
                        <tr>
                            <td class="[overflow-wrap:anywhere]">
                                <span class="font-bold">{{ $editorial->titulo }}</span>
                                <span class="menor block">{{ $editorial->revista ? "{$editorial->revista->etiqueta()} — {$editorial->revista->titulo}" : 'Sin número' }}</span>
                                @unless ($visible)
                                    <x-panel.estado valor="sin_publicar" class="mt-1">Número sin publicar</x-panel.estado>
                                @endunless
                            </td>
                            <td>
                                @include('panel._acciones', [
                                    'editar' => route('panel.editoriales.edit', $editorial),
                                    'ver' => $visible ? $editorial->enlace() : null,
                                    'borrar' => route('panel.editoriales.destroy', $editorial),
                                    'pregunta' => "¿Borrar «{$editorial->titulo}»? No se puede deshacer.",
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $editoriales->links('components.paginacion') }}
    @endif
</x-panel>
