@php $fecha = fn ($f) => \App\Support\Texto::fecha($f?->timezone('America/Santiago'), 'D MMM YYYY, HH:mm'); @endphp

<x-panel titulo="Denuncias" intro="Cada denuncia se revisa dentro de las 24 horas desde que llega.">
    <x-panel.filtros buscar="Buscar en título, descripción, ubicación o nombre">
        <x-panel.selector nombre="estado" etiqueta="Estado" :opciones="$estados" :valor="request('estado')" vacio="Todas" />
    </x-panel.filtros>

    @if ($denuncias->isEmpty())
        <p class="text-gris">{{ request('q') || request('estado') ? 'No hay denuncias con ese filtro.' : 'Todavía no hay denuncias.' }}</p>
    @else
        <ul class="max-w-3xl border-t-2 border-tinta">
            @foreach ($denuncias as $denuncia)
                @php $nombre = $denuncia->titulo ?: "Denuncia #{$denuncia->id}"; @endphp
                <li id="denuncia-{{ $denuncia->id }}" class="space-y-3 border-b border-filete py-5 [overflow-wrap:anywhere]">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-panel.estado :valor="$denuncia->estado" />
                        <span class="menor">#{{ $denuncia->id }} · {{ $fecha($denuncia->created_at) }}</span>
                    </div>
                    <h2 class="text-lg font-bold">{{ $nombre }}</h2>
                    <p class="menor !text-sm">{{ $denuncia->ubicacion }}{{ $denuncia->nombre ? " · Denuncia {$denuncia->nombre}" : '' }}</p>
                    <p class="whitespace-pre-line">{{ $denuncia->descripcion }}</p>

                    @if ($denuncia->fotos())
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($denuncia->fotos() as $foto)
                                <a href="{{ asset('storage/' . $foto) }}" target="_blank" rel="noopener">
                                    <img src="{{ \App\Support\Imagen::url($foto, 480) }}" alt="Foto {{ $loop->iteration }} de {{ $nombre }}" loading="lazy" class="h-40 w-full border border-filete object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if ($denuncia->estado === 'pendiente')
                        <div class="flex flex-wrap items-center gap-4">
                            <form method="POST" action="{{ route('panel.denuncias.aprobar', $denuncia->id) }}" data-confirmar="¿Aprobar esta denuncia y publicarla en el sitio?">
                                @csrf
                                <button type="submit" class="boton-rojo">Aprobar</button>
                            </form>
                            <form method="POST" action="{{ route('panel.denuncias.rechazar', $denuncia->id) }}" data-confirmar="¿Rechazar y borrar esta denuncia? No se puede deshacer.">
                                @csrf
                                <button type="submit" class="boton-linea">Rechazar</button>
                            </form>
                        </div>
                    @else
                        <div class="flex flex-wrap items-center gap-x-5">
                            @if ($denuncia->approved_at)
                                <span class="menor">Aprobada el {{ $fecha($denuncia->approved_at) }}</span>
                            @endif
                            <a href="{{ route('denuncia.show', $denuncia) }}" target="_blank" rel="noopener"
                                class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4">Ver</a>
                            <x-panel.borrar :accion="route('panel.denuncias.destroy', $denuncia->id)" pregunta="¿Borrar esta denuncia publicada? No se puede deshacer." />
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        {{ $denuncias->links('components.paginacion') }}
    @endif
</x-panel>
