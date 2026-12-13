{{-- Lista desplegable. `opciones` es [valor => texto]; `vacio`, el texto de la opción sin valor (null: no hay) --}}
@props(['nombre', 'etiqueta', 'opciones', 'valor' => null, 'vacio' => null, 'ayuda' => null])

@php $elegido = (string) old($nombre, $valor); @endphp

<x-panel.grupo :nombre="$nombre" :etiqueta="$etiqueta" :ayuda="$ayuda">
    <select id="{{ $nombre }}" name="{{ $nombre }}" aria-describedby="{{ $nombre }}-ayuda {{ $nombre }}-error"
        @error($nombre) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'campo !pr-10']) }}>
        @if ($vacio !== null)
            <option value="">{{ $vacio }}</option>
        @endif
        @foreach ($opciones as $opcion => $texto)
            <option value="{{ $opcion }}" @selected($elegido === (string) $opcion)>{{ $texto }}</option>
        @endforeach
    </select>
</x-panel.grupo>
