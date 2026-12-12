<x-sitio titulo="Notas" descripcion="Notas breves sobre lo que pasa en Valparaíso.">
    <x-portadilla titulo="Notas">Apuntes breves sobre lo que pasa en la ciudad.</x-portadilla>

    <div class="marco mt-10">
        <div class="grid gap-x-8 gap-y-12 border-t-2 border-tinta pt-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($noticias as $noticia)
                <x-entrada :titulo="$noticia->titulo" :enlace="$noticia->enlace()" :foto="$noticia->imagen" :extracto="\App\Support\Texto::extracto($noticia->resumen ?: $noticia->cuerpo, 160)"
                    :menor="\App\Support\Texto::fecha($noticia->fecha_publicacion)" />
            @empty
                <p class="text-xl text-gris">Todavía no hay notas publicadas.</p>
            @endforelse
        </div>
        {{ $noticias->links('components.paginacion') }}
    </div>
</x-sitio>
