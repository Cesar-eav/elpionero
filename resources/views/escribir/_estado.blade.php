{{-- Estado de una columna, dicho para su autor --}}
@if ($articulo->estaPublicada())
    <x-panel.estado valor="publicada" />
@elseif ($articulo->estado === \App\Models\Articulo::APROBADA)
    <x-panel.estado valor="aprobada">Aprobada · sale con el número</x-panel.estado>
@else
    <x-panel.estado :valor="$articulo->estado" />
@endif
