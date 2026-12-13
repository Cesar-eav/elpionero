<x-panel :titulo="$columnista->exists ? 'Editar columnista' : 'Nuevo columnista'" :volver="['Volver a los columnistas', route('panel.columnistas.index')]">
    <form method="POST" action="{{ $columnista->exists ? route('panel.columnistas.update', $columnista) : route('panel.columnistas.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @if ($columnista->exists)
            @method('PUT')
        @endif

        <x-campo nombre="nombre" etiqueta="Nombre" :value="old('nombre', $columnista->nombre)" maxlength="255" required />
        <x-campo nombre="email" tipo="email" etiqueta="Correo" :value="old('email', $columnista->email)" maxlength="255"
            ayuda="Para invitarle a escribir. No se muestra en el sitio." />
        <x-panel.area nombre="bio" etiqueta="Biografía" :valor="$columnista->bio" filas="5" />

        {{-- recorte.js: recorta en cuadrado la foto nueva o una del servidor, y la envía como archivo --}}
        <fieldset data-recorte class="space-y-3">
            <legend class="mb-1.5 font-rotulo font-bold">Foto</legend>

            @if ($columnista->foto)
                <img src="{{ \App\Support\Imagen::url($columnista->foto, 160) }}" alt="Foto actual" class="h-32 w-32 border border-filete bg-pliego object-cover">
            @endif

            <label for="foto" class="block text-sm font-semibold">{{ $columnista->foto ? 'Subir otra foto' : 'Subir una foto' }}</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp" aria-describedby="foto-ayuda"
                @error('foto') aria-invalid="true" @enderror
                class="block w-full border-2 border-tinta bg-white text-sm file:mr-4 file:min-h-[2.75rem] file:cursor-pointer file:border-0 file:bg-tinta file:px-5 file:text-sm file:font-bold file:text-papel">
            <p id="foto-ayuda" class="menor !text-sm">JPG, PNG, GIF o WebP. Se guarda lo que quede dentro del cuadro.</p>
            @error('foto')
                <p class="text-sm font-semibold text-rojo-texto">{{ $message }}</p>
            @enderror

            @if ($fotos)
                <details class="border-y border-filete" @if ($errors->has('foto_existente')) open @endif>
                    <summary class="flex min-h-[2.75rem] cursor-pointer items-center text-sm font-bold">Usar una que ya está en el servidor</summary>
                    <div class="flex max-h-72 flex-wrap gap-2 overflow-y-auto py-2">
                        @foreach ($fotos as $foto)
                            <label class="cursor-pointer border-4 border-transparent has-[:checked]:border-rojo has-[:focus-visible]:border-sol">
                                <input type="radio" name="foto_existente" value="{{ $foto }}" class="sr-only" data-url="{{ asset('storage/' . $foto) }}"
                                    @checked(old('foto_existente', $columnista->foto) === $foto)>
                                <img src="{{ \App\Support\Imagen::url($foto, 160) }}" alt="{{ basename($foto) }}" loading="lazy" class="h-20 w-20 object-cover">
                            </label>
                        @endforeach
                    </div>
                    <button type="button" data-recortar-elegida class="mb-2 min-h-[2.75rem] text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4">Recortar la elegida</button>
                </details>
                @error('foto_existente')
                    <p class="text-sm font-semibold text-rojo-texto">{{ $message }}</p>
                @enderror
            @endif

            <div data-area hidden class="space-y-2">
                <div class="h-80 border border-filete bg-tinta"><img data-imagen alt="Foto por recortar" class="block max-w-full"></div>
                <button type="button" data-quitar class="min-h-[2.75rem] text-sm font-bold underline underline-offset-4">No recortar ni subir</button>
            </div>
        </fieldset>

        <label class="flex min-h-[2.75rem] items-center gap-3 font-semibold">
            <input type="hidden" name="participa_proximo_numero" value="0">
            <input type="checkbox" name="participa_proximo_numero" value="1" class="h-5 w-5 border-2 border-tinta text-tinta focus:ring-sol"
                @checked(old('participa_proximo_numero', $columnista->participa_proximo_numero))>
            Participa en el próximo número
        </label>

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.columnistas.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>
</x-panel>
