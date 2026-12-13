{{--
    Editor de texto con formato (editor.js). El campo oculto lleva el HTML guardado tal cual y solo se
    reemplaza si la persona cambió el texto. Al guardar, comparar con ContenidoSeguro::esIgual().
--}}
@props(['nombre', 'etiqueta', 'valor' => null, 'ayuda' => null, 'guia' => 'Escribe aquí…'])

@php $html = (string) old($nombre, $valor); @endphp

<x-panel.grupo :nombre="$nombre" :etiqueta="$etiqueta" :ayuda="$ayuda" :para="$nombre . '-texto'" data-editor>
    <x-slot:junto><span data-contador class="menor"></span></x-slot:junto>
    <input type="hidden" name="{{ $nombre }}" value="{{ $html }}" data-contenido>
    {{-- El editor junta los párrafos pegados desde Word en uno solo: se le entregan ya separados --}}
    <div id="{{ $nombre }}-texto" data-texto data-inicial="{{ \App\Support\Texto::parrafos($html) }}" data-guia="{{ $guia }}" {{ $attributes->merge(['class' => 'min-h-[26rem] bg-white']) }}></div>
    <noscript><p class="mt-2 font-semibold text-rojo-texto">Para escribir aquí, activa JavaScript en tu navegador.</p></noscript>
</x-panel.grupo>
