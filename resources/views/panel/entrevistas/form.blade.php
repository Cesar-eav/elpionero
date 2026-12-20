<x-panel :titulo="$entrevista->exists ? 'Editar entrevista' : 'Nueva entrevista'" :volver="['Volver a las entrevistas', route('panel.entrevistas.index')]">
    @if ($entrevista->exists)
        <x-slot:acciones><a href="{{ $entrevista->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a></x-slot:acciones>
    @endif

    <form method="POST" action="{{ $entrevista->exists ? route('panel.entrevistas.update', $entrevista) : route('panel.entrevistas.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @if ($entrevista->exists)
            @method('PUT')
        @endif

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $entrevista->titulo)" maxlength="255" required
            :ayuda="$entrevista->exists ? 'Si cambias el título, cambia también la dirección de la entrevista.' : null" />
        <div class="grid gap-6 sm:grid-cols-2">
            <x-campo nombre="entrevistado" etiqueta="Entrevistado" :value="old('entrevistado', $entrevista->entrevistado)" maxlength="255" required />
            <x-campo nombre="cargo" etiqueta="Cargo" :value="old('cargo', $entrevista->cargo)" maxlength="255" ayuda="Opcional." />
        </div>
        <x-campo nombre="fecha_publicacion" tipo="date" etiqueta="Fecha de publicación" :value="old('fecha_publicacion', $entrevista->fecha_publicacion?->format('Y-m-d'))" required />
        <div class="grid gap-6 sm:grid-cols-2">
            <x-panel.archivo nombre="imagen" etiqueta="Imagen para celular" :actual="$entrevista->imagen"
                :ayuda="'Vertical o cuadrada. JPG, PNG o GIF de hasta 2 MB.' . ($entrevista->imagen ? ' Si no eliges otra, queda la actual.' : '')" />
            <x-panel.archivo nombre="imagen_desktop" etiqueta="Imagen para pantalla grande" :actual="$entrevista->imagen_desktop"
                :ayuda="'Horizontal. JPG, PNG o GIF de hasta 2 MB.' . ($entrevista->imagen_desktop ? ' Si no eliges otra, queda la actual.' : '')" />
        </div>
        <fieldset aria-describedby="ideas_clave-ayuda">
            <legend class="mb-1.5 block font-rotulo font-bold">Ideas clave</legend>
            <p id="ideas_clave-ayuda" class="menor mb-3 !text-sm">Opcional. Hasta tres frases que resumen la entrevista; se muestran antes del texto.</p>
            <div class="space-y-3">
                @for ($i = 0; $i < 3; $i++)
                    @php $error = $errors->first("ideas_clave.$i"); @endphp
                    <div>
                        <label for="idea_clave_{{ $i }}" class="sr-only">Idea clave {{ $i + 1 }}</label>
                        <input type="text" id="idea_clave_{{ $i }}" name="ideas_clave[{{ $i }}]" maxlength="300" class="campo"
                            value="{{ old("ideas_clave.$i", $entrevista->ideas_clave[$i] ?? null) }}" placeholder="Idea {{ $i + 1 }}"
                            @if ($error) aria-invalid="true" aria-describedby="idea_clave_{{ $i }}-error" @endif>
                        @if ($error)
                            <p id="idea_clave_{{ $i }}-error" role="alert" class="mt-2 font-rotulo text-sm font-semibold text-rojo-texto">{{ $error }}</p>
                        @endif
                    </div>
                @endfor
            </div>
            @error('ideas_clave')
                <p role="alert" class="mt-2 font-rotulo text-sm font-semibold text-rojo-texto">{{ $message }}</p>
            @enderror
        </fieldset>
        <x-panel.editor nombre="contenido" etiqueta="Texto de la entrevista" :valor="$entrevista->contenido" />

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.entrevistas.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>

    @if ($entrevista->exists)
        <div class="mt-10 max-w-3xl border-t border-filete pt-4">
            <x-panel.borrar :accion="route('panel.entrevistas.destroy', $entrevista)" :pregunta="'¿Borrar «' . $entrevista->titulo . '»? No se puede deshacer.'">Borrar esta entrevista</x-panel.borrar>
        </div>
    @endif
</x-panel>
