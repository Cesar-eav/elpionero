{{-- galeria.js: las muestra aparte del texto y al guardar las pone en su lugar --}}
<fieldset data-galeria data-subir="{{ route('panel.cable-a-tierra.imagenes', absolute: false) }}" data-tope="20" class="border-t border-filete pt-4">
    <legend class="rotulo">Imágenes dentro del texto</legend>
    <p class="menor mb-4 mt-2 !text-sm">Elige después de qué párrafo va cada una. Las automáticas se reparten parejo en el texto.</p>
    <ul data-lista hidden class="mb-4 grid gap-4 sm:grid-cols-2"></ul>
    <template>
        <li class="flex min-w-0 gap-4 border border-filete p-3">
            <img alt="" class="h-24 w-24 shrink-0 bg-pliego object-cover">
            <div class="min-w-0 flex-1">
                <label class="block text-sm font-bold">Va después de
                    <select class="campo mt-1 !pr-10 !text-sm font-normal"></select>
                </label>
                <div class="flex flex-wrap items-center gap-x-3">
                    <button type="button" class="min-h-[2.75rem] text-sm font-bold text-rojo-texto underline underline-offset-4 hover:text-tinta">Quitar</button>
                    <span data-quitada role="status" hidden class="menor">Se quita al guardar</span>
                </div>
            </div>
        </li>
    </template>
    <label for="galeria-nuevas" class="mb-1.5 block font-bold">Agregar imágenes</label>
    <input type="file" id="galeria-nuevas" multiple accept="image/jpeg,image/png,image/gif" data-maximo="5" aria-describedby="galeria-ayuda"
        class="block w-full border-2 border-tinta bg-white text-sm disabled:opacity-50 file:mr-4 file:min-h-[2.75rem] file:cursor-pointer file:border-0 file:bg-tinta file:px-5 file:text-sm file:font-bold file:text-papel">
    <p id="galeria-ayuda" class="menor mt-1.5 !text-sm">Puedes elegir varias a la vez. JPG, PNG o GIF de hasta 5 MB cada una; máximo 20 en total.</p>
    <p data-aviso role="alert" hidden class="mt-2 font-semibold text-rojo-texto"></p>
</fieldset>
