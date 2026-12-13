{{-- Estado de una columna: una aprobada puede seguir esperando que salga su número --}}
@if ($articulo->estaPublicada())
    <x-panel.estado valor="publicada" />
@elseif ($articulo->estado === \App\Models\Articulo::APROBADA)
    <x-panel.estado valor="aprobada">Aprobada · espera el número</x-panel.estado>
@else
    <x-panel.estado :valor="$articulo->estado" />
@endif
