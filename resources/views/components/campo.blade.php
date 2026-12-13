{{-- Campo de formulario con su etiqueta, ayuda y error. Los demás atributos pasan al <input> --}}
@props(['nombre', 'etiqueta', 'tipo' => 'text', 'ayuda' => null])

@php
    $error = $errors->first($nombre);
    $describe = trim(($ayuda ? "{$nombre}-ayuda " : '') . ($error ? "{$nombre}-error" : ''));
@endphp

<div>
    <label for="{{ $nombre }}" class="mb-1.5 block font-rotulo font-bold">{{ $etiqueta }}</label>
    <input type="{{ $tipo }}" id="{{ $nombre }}" name="{{ $nombre }}" @if ($error) aria-invalid="true" @endif
        @if ($describe) aria-describedby="{{ $describe }}" @endif {{ $attributes->merge(['class' => 'campo']) }}>
    @if ($ayuda)
        <p id="{{ $nombre }}-ayuda" class="menor mt-1.5 !text-sm">{{ $ayuda }}</p>
    @endif
    @if ($error)
        <p id="{{ $nombre }}-error" role="alert" class="mt-2 font-rotulo text-sm font-semibold text-rojo-texto">{{ $error }}</p>
    @endif
</div>
