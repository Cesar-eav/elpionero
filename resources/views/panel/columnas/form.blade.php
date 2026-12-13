<x-panel :titulo="$articulo->exists ? 'Editar columna' : 'Nueva columna'" :volver="['Volver a las columnas', route('panel.columnas.index')]"
    :intro="$articulo->exists ? null : 'Lo que subes aquí queda aprobado de inmediato. Si es para un número sin publicar, se verá cuando el número salga.'">
    @if ($articulo->exists)
        <x-slot:acciones>
            @include('panel.columnas._estado')
            <a href="{{ route('panel.columnas.show', $articulo) }}" class="boton-linea">{{ $articulo->sePuedeAprobar() ? 'Revisar' : 'Leer' }}</a>
            @if ($articulo->estaPublicada())
                <a href="{{ $articulo->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a>
            @endif
        </x-slot:acciones>
    @endif

    <form method="POST" action="{{ $articulo->exists ? route('panel.columnas.update', $articulo) : route('panel.columnas.store') }}" enctype="multipart/form-data" data-cable class="max-w-3xl space-y-6">
        @csrf
        @if ($articulo->exists)
            @method('PUT')
        @endif

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $articulo->titulo)" maxlength="255" required
            :ayuda="$articulo->exists ? 'Si cambias el título, cambia también la dirección de la columna.' : null" />
        <x-panel.selector nombre="columnista_id" etiqueta="Columnista" :opciones="$columnistas" :valor="$articulo->columnista_id" vacio="Elige quién firma" required />
        @if ($articulo->coautores->isNotEmpty())
            <p class="menor !text-sm">También la firma{{ $articulo->coautores->count() > 1 ? 'n' : '' }} {{ $articulo->coautores->pluck('nombre')->join(', ', ' y ') }}.</p>
        @endif
        <div class="grid gap-6 sm:grid-cols-2">
            <x-panel.selector nombre="revista_id" etiqueta="Número" :opciones="$revistas" :valor="$articulo->revista_id" vacio="Tema libre (sin revista)" />
            <x-panel.selector nombre="tema_id" etiqueta="Tema" :opciones="$temas" :valor="$articulo->tema_id" vacio="El de su número, si tiene" />
        </div>
        <x-panel.area nombre="resumen" etiqueta="Resumen" :valor="$articulo->resumen" :filas="4" maxlength="5000" ayuda="Opcional. Va bajo el título y en los listados; si no hay, en los listados sale el comienzo del texto." />
        @include('panel._portada', ['pieza' => $articulo])
        <x-panel.editor nombre="contenido" etiqueta="Texto" :valor="$articulo->contenido" ayuda="Las imágenes se agregan abajo, no dentro del editor." />
        @include('panel._galeria')

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.columnas.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>

    @if ($articulo->exists)
        <div class="mt-10 max-w-3xl border-t border-filete pt-4">
            <x-panel.borrar :accion="route('panel.columnas.destroy', $articulo)" :pregunta="'¿Borrar «' . $articulo->titulo . '»? No se puede deshacer.'">Borrar esta columna</x-panel.borrar>
        </div>
    @endif
</x-panel>
