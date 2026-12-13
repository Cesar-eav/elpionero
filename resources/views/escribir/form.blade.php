{{-- «No se guardó» no sirve aquí: al enviar una columna vacía el borrador sí queda guardado --}}
<x-panel :titulo="$articulo->exists ? 'Editar columna' : 'Nueva columna'" :volver="['Volver a mis columnas', route('escribir.index')]" falla="Revisa lo siguiente:">
    @if ($articulo->exists)
        <x-slot:acciones>
            @include('escribir._estado')
            <a href="{{ route('escribir.show', $articulo) }}" class="boton-linea">Vista previa</a>
        </x-slot:acciones>
    @endif

    @if ($articulo->estado === \App\Models\Articulo::DEVUELTA && $articulo->nota_editor)
        <div class="mb-6 max-w-3xl border-l-4 border-rojo bg-pliego p-4">
            <p class="font-bold">Comentarios del editor</p>
            <p class="mt-1 whitespace-pre-line [overflow-wrap:anywhere]">{{ $articulo->nota_editor }}</p>
        </div>
    @endif

    <form method="POST" action="{{ $articulo->exists ? route('escribir.update', $articulo) : route('escribir.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @if ($articulo->exists)
            @method('PUT')
        @endif

        <x-panel.selector nombre="revista_id" etiqueta="¿Para dónde escribes?" vacio="Tema libre" :valor="$articulo->revista_id"
            :opciones="$revistas->mapWithKeys(fn ($r) => [$r->id => $r->titulo . ($r->cierre_columnas ? ' — cierra el ' . \App\Support\Texto::fecha($r->cierre_columnas, 'D [de] MMMM') : '')])->all()"
            :ayuda="$revistas->isEmpty() ? 'Por ahora no tienes convocatorias abiertas: tu columna será de tema libre y se publicará cuando la aprobemos.' : 'Las de tema libre se publican al aprobarlas. Las de un número salen cuando se publica esa revista.'" />

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $articulo->titulo)" maxlength="255" required placeholder="Un título claro y con gancho" />

        <x-panel.archivo nombre="imagen" etiqueta="Imagen de portada" :actual="$articulo->foto()" :maximo="20" encuadrar acepta="image/jpeg,image/png,image/gif,image/webp"
            :ayuda="'La que acompaña tu columna en el sitio, en formato horizontal 16:9. JPG, PNG, GIF o WebP de hasta 20 MB. ' . ($articulo->foto() ? 'Si no eliges otra, queda la actual.' : 'La necesitas para enviar a revisión.')" />

        <x-panel.editor nombre="contenido" etiqueta="Tu columna" :valor="$articulo->contenido" guia="Escribe aquí tu columna…"
            ayuda="Usa subtítulos para ordenar las ideas. Si quieres más imágenes dentro del texto, las agrega el equipo al publicar." />

        <div class="flex flex-wrap items-center gap-3">
            {{-- Va primero: es el que se usa al presionar Enter en el título --}}
            <button type="submit" name="accion" value="guardar" class="boton-linea">Guardar borrador</button>
            <button type="submit" name="accion" value="enviar" class="boton-rojo"
                data-confirmar="¿Enviar la columna a revisión? Después no podrás editarla, salvo que te la devolvamos con comentarios.">Enviar a revisión</button>
        </div>
        <p class="menor !text-sm">Una vez enviada no podrás editarla, salvo que te la devolvamos con comentarios.</p>
    </form>
</x-panel>
