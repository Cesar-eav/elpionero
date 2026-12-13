{{--
    Campo de formulario con su etiqueta, ayuda y error. Los demás atributos pasan al <input>.
    `id` y `bolsa` (de errores): para cuando hay varios formularios en la misma página.
--}}
@props(['nombre', 'etiqueta', 'tipo' => 'text', 'ayuda' => null, 'id' => null, 'bolsa' => 'default'])

@php
    $id ??= $nombre;
    $error = $errors->getBag($bolsa)->first($nombre);
    $describe = trim(($ayuda ? "{$id}-ayuda " : '') . ($error ? "{$id}-error" : ''));
@endphp

<div>
    <label for="{{ $id }}" class="mb-1.5 block font-rotulo font-bold">{{ $etiqueta }}</label>
    <input type="{{ $tipo }}" id="{{ $id }}" name="{{ $nombre }}" @if ($error) aria-invalid="true" @endif
        @if ($describe) aria-describedby="{{ $describe }}" @endif {{ $attributes->merge(['class' => 'campo']) }}>
    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="menor mt-1.5 !text-sm">{{ $ayuda }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" role="alert" class="mt-2 font-rotulo text-sm font-semibold text-rojo-texto">{{ $error }}</p>
    @endif
</div>
