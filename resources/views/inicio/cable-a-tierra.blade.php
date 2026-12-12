<x-sitio titulo="Cable a Tierra" descripcion="Cable a Tierra: las columnas que El Pionero de Valparaíso publica entre un número y otro de la revista.">
    <x-portadilla titulo="Cable a Tierra">Las columnas que salen entre un número y otro de la revista, mientras el tema está vivo.</x-portadilla>

    <div class="marco mt-10">
        <div class="grid gap-x-8 gap-y-12 border-t-2 border-tinta pt-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($columnas as $columna)
                <x-entrada :titulo="$columna->titulo" :enlace="$columna->enlace()" :foto="$columna->foto()" :antetitulo="$columna->temaEfectivo()?->nombre" :extracto="$columna->extracto(150)"
                    :firma="collect($columna->firmas())->pluck('nombre')->join(', ', ' y ')"
                    :menor="\App\Support\Texto::fecha($columna->fecha(), 'D MMM YYYY') . ' · ' . $columna->minutosLectura() . ' min'" />
            @empty
                <p class="text-xl text-gris">Todavía no hay columnas publicadas.</p>
            @endforelse
        </div>
        {{ $columnas->links('components.paginacion') }}
    </div>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
