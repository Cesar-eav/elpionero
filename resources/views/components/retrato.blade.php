{{-- Retrato en blanco y negro de quien firma; sin foto, sus iniciales --}}
@props(['firma', 'ancho' => 160])

@if (!empty($firma['foto']))
    <img src="{{ \App\Support\Imagen::url($firma['foto'], $ancho) }}" alt="" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'retrato']) }}>
@else
    @php
        $iniciales = collect(explode(' ', $firma['nombre'] ?? ''))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp
    <span aria-hidden="true" {{ $attributes->merge(['class' => 'monograma']) }}>{{ $iniciales }}</span>
@endif
