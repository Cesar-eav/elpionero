<x-panel :titulo="$noticia->exists ? 'Editar noticia' : 'Nueva noticia'" :volver="['Volver a las noticias', route('panel.noticias.index')]">
    @if ($noticia->exists)
        <x-slot:acciones><a href="{{ $noticia->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a></x-slot:acciones>
    @endif

    <form method="POST" action="{{ $noticia->exists ? route('panel.noticias.update', $noticia) : route('panel.noticias.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @if ($noticia->exists)
            @method('PUT')
        @endif

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $noticia->titulo)" maxlength="255" required
            :ayuda="$noticia->exists ? 'Si cambias el título, cambia también la dirección de la noticia.' : null" />
        <x-panel.area nombre="resumen" etiqueta="Resumen" :valor="$noticia->resumen" maxlength="500" ayuda="Opcional, hasta 500 caracteres." :filas="3" />
        <x-campo nombre="fecha_publicacion" tipo="date" etiqueta="Fecha de publicación" :value="old('fecha_publicacion', $noticia->fecha_publicacion?->format('Y-m-d'))" required />
        <x-panel.archivo nombre="imagen" etiqueta="Imagen" :actual="$noticia->imagen" />
        <x-panel.editor nombre="cuerpo" etiqueta="Texto" :valor="$noticia->cuerpo" />

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.noticias.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>

    @if ($noticia->exists)
        <div class="mt-10 max-w-3xl border-t border-filete pt-4">
            <x-panel.borrar :accion="route('panel.noticias.destroy', $noticia)" :pregunta="'¿Borrar «' . $noticia->titulo . '»? No se puede deshacer.'">Borrar esta noticia</x-panel.borrar>
        </div>
    @endif
</x-panel>
