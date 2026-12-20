<x-pieza
    :modelo="$entrevista"
    :titulo="$entrevista->titulo"
    rotulo="Entrevista"
    :enlace="$entrevista->enlace()"
    :contenido="$entrevista->contenido"
    :firmas="$entrevista->entrevistado ? [['nombre' => $entrevista->entrevistado, 'oficio' => $entrevista->cargo, 'foto' => null, 'enlace' => null]] : []"
    anteponer="Entrevista a"
    :fecha="$entrevista->fecha_publicacion"
    :foto="$entrevista->foto()"
    :capitular="false"
    :claves="$entrevista->ideas_clave ?? []"
    datos="Article"
>
    @if ($otras->isNotEmpty())
        <section class="marco mt-16">
            <x-encabezado titulo="Otras entrevistas" :enlace="url('entrevistas')" texto="Todas las entrevistas" />
            <div class="grid gap-x-10 gap-y-8 md:grid-cols-3">
                @foreach ($otras as $otra)
                    <x-entrada :titulo="$otra->titulo" :enlace="$otra->enlace()" nivel="h3" :foto="$otra->foto()" :firma="$otra->entrevistado" :menor="$otra->cargo" />
                @endforeach
            </div>
        </section>
    @endif
</x-pieza>
