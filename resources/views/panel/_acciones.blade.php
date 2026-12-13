{{-- Acciones de una fila de listado. `ver` es la dirección pública (null: aún no se ve); `antes`, un enlace propio [texto, dirección]; `borrar` null: no se ofrece --}}
@php $clase = 'inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto'; @endphp

<div class="flex flex-wrap items-center justify-end gap-x-4">
    @isset($antes)
        <a href="{{ $antes[1] }}" class="{{ $clase }}">{{ $antes[0] }}</a>
    @endisset
    <a href="{{ $editar }}" class="{{ $clase }}">Editar</a>
    @if ($ver)
        <a href="{{ $ver }}" target="_blank" rel="noopener" class="{{ $clase }}">Ver</a>
    @endif
    @if ($borrar)
        <x-panel.borrar :accion="$borrar" :pregunta="$pregunta" />
    @endif
</div>
