{{-- Texto de varias líneas, sin formato. Después de un error conserva lo escrito (old) --}}
@props(['nombre', 'etiqueta', 'valor' => null, 'ayuda' => null, 'filas' => 4])

<x-panel.grupo :nombre="$nombre" :etiqueta="$etiqueta" :ayuda="$ayuda">
    <textarea id="{{ $nombre }}" name="{{ $nombre }}" rows="{{ $filas }}" aria-describedby="{{ $nombre }}-ayuda {{ $nombre }}-error"
        @error($nombre) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'campo block']) }}>{{ old($nombre, $valor) }}</textarea>
</x-panel.grupo>
