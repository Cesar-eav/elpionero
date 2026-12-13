<x-panel titulo="Columnistas">
    <x-slot:acciones><a href="{{ route('panel.columnistas.create') }}" class="boton-rojo">Nuevo columnista</a></x-slot:acciones>

    <x-panel.filtros buscar="Buscar por nombre o correo" />

    @if ($columnistas->isEmpty())
        <p class="text-gris">{{ request('q') ? 'Ningún columnista calza con esa búsqueda.' : 'Todavía no hay columnistas.' }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Columnista</th><th scope="col" class="hidden sm:table-cell">Cuenta</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($columnistas as $columnista)
                        @php $cuantas = $columnista->articulos_count + $columnista->coautorias_count; @endphp
                        <tr>
                            <td>
                                <div class="flex items-start gap-3">
                                    <x-retrato :firma="['nombre' => $columnista->nombre, 'foto' => $columnista->foto]" class="h-12 w-12 text-base" />
                                    <div class="min-w-0 [overflow-wrap:anywhere]">
                                        <span class="font-bold">{{ $columnista->nombre }}</span>
                                        <span class="menor block">{{ $columnista->email ?: 'Sin correo' }}</span>
                                        <span class="menor block">{{ $cuantas }} {{ $cuantas === 1 ? 'columna' : 'columnas' }}</span>
                                        <div class="sm:hidden">
                                            <x-panel.estado :valor="\App\Support\Columnistas::estadoCuenta($columnista)" />
                                            @include('panel.columnistas._invitar')
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden sm:table-cell">
                                <x-panel.estado :valor="\App\Support\Columnistas::estadoCuenta($columnista)" />
                                @include('panel.columnistas._invitar')
                            </td>
                            <td>
                                @include('panel._acciones', [
                                    'antes' => ['Ficha', route('panel.columnistas.show', $columnista)],
                                    'editar' => route('panel.columnistas.edit', $columnista),
                                    'ver' => $columnista->enlace(),
                                    'borrar' => $columnista->todas_count + $columnista->coautorias_count ? null : route('panel.columnistas.destroy', $columnista),
                                    'pregunta' => "¿Borrar a {$columnista->nombre}? No se puede deshacer.",
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $columnistas->links('components.paginacion') }}
    @endif
</x-panel>
