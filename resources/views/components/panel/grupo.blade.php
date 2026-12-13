{{-- Etiqueta, ayuda y error alrededor de un control. Lo usan area, selector, archivo y editor --}}
@props(['nombre', 'etiqueta', 'ayuda' => null, 'para' => null])

@php $error = $errors->first($nombre); @endphp

<div {{ $attributes }}>
    <div class="mb-1.5 flex items-baseline justify-between gap-4">
        <label id="{{ $nombre }}-etiqueta" for="{{ $para ?? $nombre }}" class="block font-rotulo font-bold">{{ $etiqueta }}</label>
        {{ $junto ?? '' }}
    </div>
    {{ $slot }}
    @if ($ayuda)
        <p id="{{ $nombre }}-ayuda" class="menor mt-1.5 !text-sm">{{ $ayuda }}</p>
    @endif
    @if ($error)
        <p id="{{ $nombre }}-error" class="mt-2 font-rotulo text-sm font-semibold text-rojo-texto">{{ $error }}</p>
    @endif
</div>
