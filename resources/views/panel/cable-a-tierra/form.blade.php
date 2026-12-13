@php
    // Después de un error mandan las filas enviadas, con su mismo número: los errores vienen con él
    $filas = session()->hasOldInput() ? array_filter((array) old('autores', []), 'is_array') : $autores;
    $tope = \App\Http\Controllers\Panel\CableATierraController::MAX_AUTORES;
@endphp

<x-panel :titulo="$cable->exists ? 'Editar Cable a Tierra' : 'Nuevo Cable a Tierra'" :volver="['Volver a Cable a Tierra', route('panel.cable-a-tierra.index')]">
    @if ($cable->exists)
        <x-slot:acciones>
            <x-panel.estado :valor="$cable->publicado ? 'publicada' : 'sin_publicar'" />
            <a href="{{ route('panel.cable-a-tierra.show', $cable) }}" class="boton-linea">Vista previa</a>
            @if ($cable->publicado)
                <a href="{{ $cable->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a>
            @endif
        </x-slot:acciones>
    @endif

    <form method="POST" action="{{ $cable->exists ? route('panel.cable-a-tierra.update', $cable) : route('panel.cable-a-tierra.store') }}" enctype="multipart/form-data" data-cable class="max-w-3xl space-y-6">
        @csrf
        @if ($cable->exists)
            @method('PUT')
        @endif

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $cable->titulo)" maxlength="255" required />
        <x-campo nombre="slug" etiqueta="Dirección" :value="old('slug', $cable->slug)" maxlength="255" autocapitalize="none" spellcheck="false"
            :ayuda="'Lo que sigue a ' . url('cable-a-tierra') . '/. ' . ($cable->exists ? 'No cambia con el título. Si la cambias, los enlaces ya compartidos dejan de funcionar.' : 'Si la dejas vacía, se arma con el título.')" />

        <div class="grid gap-6 sm:grid-cols-2">
            <x-campo nombre="fecha_publicacion" tipo="date" etiqueta="Fecha de publicación" :value="old('fecha_publicacion', $cable->fecha_publicacion?->format('Y-m-d'))" required />
            <x-panel.selector nombre="tema_id" etiqueta="Tema" :opciones="$temas" :valor="$cable->tema_id" vacio="Sin tema" />
        </div>

        <div>
            <input type="hidden" name="publicado" value="0">
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="publicado" value="1" class="mt-0.5 h-5 w-5 shrink-0 border-2 border-tinta text-tinta focus:ring-sol" @checked(old('publicado', $cable->publicado))>
                <span>
                    <span class="block font-bold">Publicada (visible en el sitio)</span>
                    <span class="menor block !text-sm">Desmárcala para guardarla como borrador.</span>
                </span>
            </label>
        </div>

        <fieldset data-autores data-tope="{{ $tope }}" data-siguiente="{{ $filas ? max(array_keys($filas)) + 1 : 0 }}" class="border-t border-filete pt-4">
            <legend class="rotulo">Autores</legend>
            <p class="menor mb-4 mt-2 !text-sm">Si no agregas a nadie, firma El Pionero de Valparaíso. Hasta {{ $tope }}, en el orden en que firman. Si alguien ya es columnista o firmó antes con foto, en el sitio sale con esa foto.</p>
            @error('autores')
                <p class="mb-4 text-sm font-semibold text-rojo-texto">{{ $message }}</p>
            @enderror
            <div data-filas class="space-y-4">
                @foreach ($filas as $i => $autor)
                    @include('panel.cable-a-tierra._autor')
                @endforeach
            </div>
            <template>@include('panel.cable-a-tierra._autor', ['i' => '__i__', 'autor' => []])</template>
            <button type="button" data-agregar class="boton-linea mt-4">Agregar autor</button>
            @if ($errors->any())
                <p class="mt-2 text-sm font-semibold">Si habías elegido una foto, elígela otra vez.</p>
            @endif
        </fieldset>

        <x-panel.area nombre="resumen" etiqueta="Resumen" :valor="$cable->resumen" :filas="5" maxlength="5000" required ayuda="Va bajo el título y en los listados. Idealmente, menos de 600 caracteres." />

        @include('panel._portada', ['pieza' => $cable])

        <x-panel.editor nombre="contenido" etiqueta="Texto" :valor="$cable->contenido" ayuda="Las imágenes se agregan abajo, no dentro del editor." />

        @include('panel._galeria')

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.cable-a-tierra.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>

    @if ($cable->exists)
        <div class="mt-10 max-w-3xl border-t border-filete pt-4">
            <x-panel.borrar :accion="route('panel.cable-a-tierra.destroy', $cable)" :pregunta="'¿Borrar «' . $cable->titulo . '»? No se puede deshacer.'">Borrar esta columna</x-panel.borrar>
        </div>
    @endif
</x-panel>
