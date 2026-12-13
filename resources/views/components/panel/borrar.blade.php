{{-- Botón de borrar, con confirmación. Es un formulario propio: va fuera del formulario de edición --}}
@props(['accion', 'pregunta' => '¿Borrar? No se puede deshacer.'])

<form method="POST" action="{{ $accion }}" data-confirmar="{{ $pregunta }}" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => 'min-h-[2.75rem] font-rotulo text-sm font-bold text-rojo-texto underline underline-offset-4 hover:text-tinta']) }}>{{ $slot->isEmpty() ? 'Borrar' : $slot }}</button>
</form>
