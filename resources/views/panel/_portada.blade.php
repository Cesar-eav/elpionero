{{-- Portadas y video de `$pieza`, comunes a columnas y Cable a Tierra. El formulario necesita data-cable (cable.js) --}}
<div class="grid gap-6 sm:grid-cols-2">
    <x-panel.archivo nombre="imagen" etiqueta="Portada para celular" :actual="$pieza->imagen"
        :ayuda="'Vertical o cuadrada. JPG, PNG o GIF de hasta 2 MB.' . ($pieza->imagen ? ' Si no eliges otra, queda la actual.' : '')" />
    <x-panel.archivo nombre="imagen_desktop" etiqueta="Portada para pantalla grande" :actual="$pieza->imagen_desktop"
        :ayuda="'Horizontal. JPG, PNG o GIF de hasta 2 MB.' . ($pieza->imagen_desktop ? ' Si no eliges otra, queda la actual.' : '')" />
</div>

<div data-video>
    <x-campo nombre="video_youtube" etiqueta="Video de YouTube" :value="old('video_youtube', $pieza->video_youtube)" maxlength="255" inputmode="url"
        ayuda="Opcional. Pega la dirección del video; si hay, sale en lugar de la portada." />
    <p data-aviso role="status" hidden class="mt-2 text-sm font-semibold text-rojo-texto">Esa dirección no parece de un video de YouTube: así no se mostrará.</p>
    <div data-vista hidden class="mt-3 aspect-video max-w-md bg-tinta"></div>
</div>
