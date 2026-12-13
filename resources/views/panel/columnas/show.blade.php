{{-- Revisión: la columna se lee como en el sitio y debajo se decide --}}
<x-panel :titulo="$articulo->titulo" :volver="['Volver a las columnas', route('panel.columnas.index')]">
    <x-slot:acciones>
        <a href="{{ route('panel.columnas.edit', $articulo) }}" class="boton-linea">Editar</a>
        @if ($articulo->estaPublicada())
            <a href="{{ $articulo->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a>
        @endif
    </x-slot:acciones>

    <div class="max-w-columna">
        <div class="flex items-center gap-4 border-b border-filete pb-4">
            @if ($firma = $articulo->firmas()[0] ?? null)
                <x-retrato :firma="$firma" class="h-16 w-14 text-xl" />
            @endif
            <div class="min-w-0">
                <p class="font-bold">{{ $firma ? 'Por ' . collect($articulo->firmas())->pluck('nombre')->join(', ', ' y ') : 'Sin firma' }}</p>
                <p class="menor !text-sm">
                    {{ $articulo->revista ? "{$articulo->revista->etiqueta()} — {$articulo->revista->titulo}" : 'Tema libre' }}
                    @if ($tema = $articulo->temaEfectivo())
                        · {{ $tema->nombre }}
                    @endif
                    · {{ \App\Support\Texto::minutos($articulo->contenido) }} min de lectura
                </p>
                <p class="mt-1.5 flex flex-wrap items-center gap-2">
                    @include('panel.columnas._estado')
                    @if ($articulo->enviada_at)
                        <span class="menor">Enviada el {{ \App\Support\Texto::fecha($articulo->enviada_at->copy()->timezone('America/Santiago'), 'D MMM YYYY, HH:mm') }}</span>
                    @endif
                </p>
            </div>
        </div>

        @if ($articulo->resumen)
            <p class="mt-6 font-lectura text-xl leading-snug text-gris">{{ $articulo->resumen }}</p>
        @endif
        @if ($articulo->foto())
            <img src="{{ \App\Support\Imagen::url($articulo->foto(), 960) }}" alt="Portada" class="mt-6 max-h-[28rem] w-full bg-pliego object-contain">
        @endif

        <div class="lectura py-6">{!! \App\Support\Texto::parrafos($articulo->contenido) !!}</div>

        <div class="border-t-2 border-tinta pt-6">
            @if ($articulo->nota_editor)
                <div class="mb-6 border-l-4 border-filete bg-pliego p-4">
                    <p class="font-bold">Última nota enviada</p>
                    <p class="mt-1 whitespace-pre-line [overflow-wrap:anywhere]">{{ $articulo->nota_editor }}</p>
                </div>
            @endif

            @if ($articulo->estado === \App\Models\Articulo::BORRADOR)
                <p class="text-gris">Es un borrador: su autor todavía no lo envía a revisión.</p>
            @else
                <form method="POST" action="{{ route($articulo->sePuedeAprobar() ? 'panel.columnas.aprobar' : 'panel.columnas.devolver', $articulo) }}" class="space-y-4">
                    @csrf
                    <x-panel.area nombre="nota_editor" etiqueta="Nota para el columnista" maxlength="2000" :filas="4"
                        :ayuda="$articulo->sePuedeAprobar() && $articulo->sePuedeDevolver() ? 'Obligatoria si la devuelves; opcional al aprobar. Le llega por correo.' : ($articulo->sePuedeAprobar() ? 'Opcional. Le llega por correo.' : 'Obligatoria para devolverla. Le llega por correo.')" />
                    @if ($articulo->sePuedeAprobar() && $articulo->revista && ! $articulo->revista->publicada)
                        <p class="menor !text-sm">Al aprobarla queda lista y se publica cuando marques «{{ $articulo->revista->titulo }}» como publicada.</p>
                    @endif
                    <div class="flex flex-wrap gap-3">
                        @if ($articulo->sePuedeAprobar())
                            <button type="submit" formaction="{{ route('panel.columnas.aprobar', $articulo) }}" class="boton-tinta">Aprobar</button>
                        @endif
                        @if ($articulo->sePuedeDevolver())
                            <button type="submit" formaction="{{ route('panel.columnas.devolver', $articulo) }}" class="boton-linea"
                                @if ($articulo->estado === \App\Models\Articulo::APROBADA) data-confirmar="¿Devolver esta columna? Deja de estar aprobada y, si ya se veía, sale del sitio." @endif>Devolver con comentarios</button>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        <div class="mt-10 border-t border-filete pt-4">
            <x-panel.borrar :accion="route('panel.columnas.destroy', $articulo)" :pregunta="'¿Borrar «' . $articulo->titulo . '»? No se puede deshacer.'">Borrar esta columna</x-panel.borrar>
        </div>
    </div>
</x-panel>
