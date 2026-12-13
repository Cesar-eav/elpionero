{{-- Acciones de una fila de listado. `ver` es la dirección pública (null: aún no se ve) --}}
@php $clase = 'inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto'; @endphp

<div class="flex flex-wrap items-center justify-end gap-x-4">
    <a href="{{ $editar }}" class="{{ $clase }}">Editar</a>
    @if ($ver)
        <a href="{{ $ver }}" target="_blank" rel="noopener" class="{{ $clase }}">Ver</a>
    @endif
    <x-panel.borrar :accion="$borrar" :pregunta="$pregunta" />
</div>
