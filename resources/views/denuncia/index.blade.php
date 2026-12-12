<x-sitio titulo="Denuncias ciudadanas" descripcion="Problemas de la ciudad reportados por vecinas y vecinos de Valparaíso, con fotos y ubicación.">
    <x-portadilla titulo="Denuncias ciudadanas">
        Problemas de la ciudad que reportan vecinas y vecinos, con foto y lugar.
    </x-portadilla>

    <div class="marco mt-7">
        <a href="{{ route('denuncia.formulario') }}" class="boton-rojo">Denunciar un problema</a>

        <div class="mt-10 grid gap-x-8 gap-y-12 border-t-2 border-tinta pt-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($denuncias as $denuncia)
                <x-entrada :titulo="$denuncia->titulo" :enlace="route('denuncia.show', $denuncia)" :foto="$denuncia->fotos()[0] ?? null" :antetitulo="$denuncia->ubicacion"
                    :extracto="\App\Support\Texto::extracto(e($denuncia->descripcion), 150)"
                    :menor="($denuncia->nombre ?: 'Anónimo') . ' · ' . \App\Support\Texto::fecha($denuncia->created_at, 'D MMM YYYY')" />
            @empty
                <p class="text-xl text-gris">Todavía no hay denuncias publicadas.</p>
            @endforelse
        </div>
        {{ $denuncias->links('components.paginacion') }}
    </div>
</x-sitio>
