{{-- Columna: de la revista (Articulo) o de Cable a Tierra --}}
<x-pieza
    :modelo="$columna"
    :titulo="$columna->titulo"
    :rotulo="$columna->rotulo()"
    :enlace="$columna->enlace()"
    :contenido="$columna->contenido"
    :bajada="$columna->resumen"
    :tema="$columna->temaEfectivo()"
    :firmas="$columna->firmas()"
    :fecha="$columna->fecha()"
    :foto="$columna->foto()"
    :video="$columna->video_youtube"
    :revista="$columna->revista_id ? $columna->revista : null"
>
    @if ($relacionadas->isNotEmpty())
        <section class="marco mt-16">
            <x-encabezado titulo="Otras miradas" :enlace="$columna->temaEfectivo()?->enlace() ?? url('columnas')"
                :texto="$columna->temaEfectivo() ? 'Más sobre ' . Str::lower($columna->temaEfectivo()->nombre) : 'Todas las columnas'" />
            <div class="grid gap-x-8 gap-y-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($relacionadas as $otra)
                    <x-tarjeta-columna :columna="$otra" />
                @endforeach
            </div>
        </section>
    @endif
</x-pieza>
