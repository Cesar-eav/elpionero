{{--
    Subir un archivo. archivos.js revisa tipo y peso al elegirlo y muestra la vista previa.
    `actual` es la ruta guardada en el disco público; `maximo` va en MB y debe calzar con la validación.
    El formulario necesita enctype="multipart/form-data".
    Con `encuadrar`, portada.js deja ajustar la foto en 16:9 antes de subirla.
--}}
@props(['nombre', 'etiqueta', 'actual' => null, 'acepta' => 'image/jpeg,image/png,image/gif', 'maximo' => 2, 'ayuda' => null, 'encuadrar' => false])

@php
    $ayuda ??= (str_contains($acepta, 'image/') ? 'JPG, PNG o GIF' : 'Archivo') . " de hasta {$maximo} MB." . ($actual ? ' Si no eliges otro, queda el actual.' : '');
    $esImagen = $actual && preg_match('/\.(jpe?g|png|gif|webp)$/i', $actual);
@endphp

<x-panel.grupo :nombre="$nombre" :etiqueta="$etiqueta" :ayuda="$ayuda" data-archivo :data-portada="$encuadrar">
    <div data-vista class="mb-3">
        @if ($esImagen)
            <img src="{{ \App\Support\Imagen::url($actual, 480) }}" alt="Imagen actual" class="max-h-56 w-auto max-w-full border border-filete bg-pliego">
        @elseif ($actual)
            <a href="{{ asset('storage/' . $actual) }}" target="_blank" rel="noopener" class="break-all font-semibold underline decoration-rojo decoration-2 underline-offset-4">{{ basename($actual) }}</a>
        @endif
    </div>
    <input type="file" id="{{ $nombre }}" name="{{ $nombre }}" accept="{{ $acepta }}" data-maximo="{{ $maximo }}" aria-describedby="{{ $nombre }}-aviso {{ $nombre }}-ayuda {{ $nombre }}-error"
        @error($nombre) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'block w-full border-2 border-tinta bg-white text-sm file:mr-4 file:min-h-[2.75rem] file:cursor-pointer file:border-0 file:bg-tinta file:px-5 file:text-sm file:font-bold file:text-papel']) }}>
    <p id="{{ $nombre }}-aviso" data-aviso role="alert" hidden class="mt-2 text-sm font-semibold text-rojo-texto"></p>
    @if ($encuadrar)
        <div data-area hidden class="mt-3">
            <div class="h-[16rem] bg-pliego sm:h-[24rem]">
                <img data-imagen alt="Foto por encuadrar" class="block max-w-full">
            </div>
            <p class="menor mt-2 !text-sm">Arrastra la foto para moverla. Lo que quede dentro del cuadro es tu portada.</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <button type="button" data-accion="acercar" class="boton-linea">Acercar</button>
                <button type="button" data-accion="alejar" class="boton-linea">Alejar</button>
                <button type="button" data-accion="girar" class="boton-linea">Girar</button>
                <button type="button" data-accion="restablecer" class="boton-linea">Restablecer</button>
            </div>
            <p data-nitidez role="status" hidden class="mt-2 text-sm font-semibold text-rojo-texto">Con este encuadre la portada puede verse poco nítida. Aleja un poco o usa una foto más grande.</p>
        </div>
    @endif
    @if ($errors->any() && ! $errors->has($nombre))
        <p class="mt-2 text-sm font-semibold">Si habías elegido un archivo, elígelo otra vez.</p>
    @endif
</x-panel.grupo>
