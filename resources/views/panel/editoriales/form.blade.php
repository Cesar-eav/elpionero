@php $visible = $editorial->exists && (! $editorial->revista || $editorial->revista->publicada); @endphp

<x-panel :titulo="$editorial->exists ? 'Editar editorial' : 'Nueva editorial'" :volver="['Volver a las editoriales', route('panel.editoriales.index')]">
    @if ($visible)
        <x-slot:acciones><a href="{{ $editorial->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a></x-slot:acciones>
    @endif

    <form method="POST" action="{{ $editorial->exists ? route('panel.editoriales.update', $editorial) : route('panel.editoriales.store') }}" class="max-w-3xl space-y-6">
        @csrf
        @if ($editorial->exists)
            @method('PUT')
        @endif

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $editorial->titulo)" maxlength="255" required
            :ayuda="$editorial->exists ? 'Si cambias el título, cambia también la dirección de la editorial.' : null" />
        <x-panel.selector nombre="revista_id" etiqueta="Número de la revista" :opciones="$revistas" :valor="$editorial->revista_id" vacio="Elige un número" required />
        <x-panel.editor nombre="contenido" etiqueta="Texto" :valor="$editorial->contenido" />

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.editoriales.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>

    @if ($editorial->exists)
        <div class="mt-10 max-w-3xl border-t border-filete pt-4">
            <x-panel.borrar :accion="route('panel.editoriales.destroy', $editorial)" :pregunta="'¿Borrar «' . $editorial->titulo . '»? No se puede deshacer.'">Borrar esta editorial</x-panel.borrar>
        </div>
    @endif
</x-panel>
