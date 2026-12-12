<x-pieza
    :modelo="$editorial"
    :titulo="$editorial->titulo"
    rotulo="Editorial"
    :enlace="$editorial->enlace()"
    :contenido="$editorial->contenido"
    :tema="$editorial->revista?->tema"
    :fecha="$editorial->fecha()"
    :revista="$editorial->revista"
>
    @if ($otras->isNotEmpty())
        <section class="marco mt-16">
            <x-encabezado titulo="Otras editoriales" :enlace="url('editoriales')" texto="Todas las editoriales" />
            <div class="grid gap-x-10 gap-y-8 md:grid-cols-3">
                @foreach ($otras as $otra)
                    <x-entrada :titulo="$otra->titulo" :enlace="$otra->enlace()" nivel="h3" :antetitulo="$otra->revista?->etiqueta()" />
                @endforeach
            </div>
        </section>
    @endif
</x-pieza>
