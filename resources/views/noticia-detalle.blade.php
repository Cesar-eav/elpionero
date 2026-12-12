<x-pieza
    :modelo="$noticia"
    :titulo="$noticia->titulo"
    rotulo="Nota"
    :enlace="$noticia->enlace()"
    :contenido="$noticia->cuerpo"
    :bajada="$noticia->resumen"
    :fecha="$noticia->fecha_publicacion"
    :foto="$noticia->imagen"
    :capitular="false"
    datos="NewsArticle"
>
    <p class="marco mt-12"><a href="{{ route('noticias.index') }}" class="mx-auto block max-w-columna py-2 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Todas las notas</a></p>
</x-pieza>
