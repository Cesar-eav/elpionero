{{-- Etiqueta de estado de una columna para su autor --}}
@php
    $publicada = $articulo->estado === 'aprobada' && (! $articulo->revista_id || $articulo->revista?->publicada);
    [$texto, $clase] = match ($articulo->estado) {
        'borrador' => ['Borrador', 'bg-gray-100 text-gray-700 border-gray-300'],
        'enviada' => ['En revisión', 'bg-amber-50 text-amber-800 border-amber-300'],
        'devuelta' => ['Con comentarios', 'bg-red-50 text-red-700 border-red-300'],
        'aprobada' => $publicada
            ? ['Publicada', 'bg-green-50 text-green-800 border-green-300']
            : ['Aprobada · sale con el número', 'bg-blue-50 text-blue-800 border-blue-300'],
        default => [$articulo->estado, 'bg-gray-100 text-gray-700 border-gray-300'],
    };
@endphp
<span class="inline-block whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $clase }}">{{ $texto }}</span>
