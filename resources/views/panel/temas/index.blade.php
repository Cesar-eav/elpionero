@php $boton = 'inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto'; @endphp

<x-panel titulo="Temas" intro="Ordenan las columnas en la página Temas y en la portada. Se asignan en cada revista (sus columnas lo heredan), columna o Cable a Tierra. Un tema sin columnas no se muestra.">
    <form method="POST" action="{{ $editando ? route('panel.temas.update', $editando) : route('panel.temas.store') }}" class="mb-10 max-w-3xl space-y-4 border-y border-filete py-4">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <h2 class="rotulo">{{ $editando ? 'Editar tema' : 'Nuevo tema' }}</h2>
        <x-campo nombre="nombre" etiqueta="Nombre" :value="old('nombre', $editando?->nombre)" maxlength="60" required />
        <x-campo nombre="descripcion" etiqueta="Descripción" :value="old('descripcion', $editando?->descripcion)" maxlength="255" ayuda="Opcional: una frase, se ve en el sitio." />

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">{{ $editando ? 'Guardar' : 'Agregar' }}</button>
            @if ($editando)
                <a href="{{ route('panel.temas.index') }}" class="{{ $boton }}">Cancelar</a>
            @endif
        </div>
    </form>

    @if ($temas->isEmpty())
        <p class="text-gris">Todavía no hay temas.</p>
    @else
        <ol class="max-w-3xl border-t-2 border-tinta">
            @foreach ($temas as $tema)
                @php $total = $columnas[$tema->id] ?? 0; @endphp
                <li id="tema-{{ $tema->id }}" class="flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-filete py-3">
                    <div class="flex gap-1">
                        @foreach (['subir' => ['▲', 'Subir', $loop->first], 'bajar' => ['▼', 'Bajar', $loop->last]] as $direccion => [$flecha, $verbo, $tope])
                            <form method="POST" action="{{ route('panel.temas.mover', $tema) }}">
                                @csrf
                                <input type="hidden" name="direccion" value="{{ $direccion }}">
                                <button type="submit" @disabled($tope) aria-label="{{ $verbo }} {{ $tema->nombre }}"
                                    class="flex h-11 w-11 items-center justify-center border-2 border-tinta hover:bg-tinta hover:text-papel disabled:border-filete disabled:text-filete disabled:hover:bg-transparent">{{ $flecha }}</button>
                            </form>
                        @endforeach
                    </div>
                    <div class="min-w-[12rem] flex-1 [overflow-wrap:anywhere]">
                        <p class="font-bold">{{ $tema->nombre }}</p>
                        <p class="text-sm">{{ $tema->descripcion ?: 'Sin descripción' }}</p>
                        <p class="menor">{{ $total }} {{ $total === 1 ? 'columna' : 'columnas' }} · {{ $tema->revistas_count }} {{ $tema->revistas_count === 1 ? 'revista' : 'revistas' }}</p>
                    </div>
                    <div class="flex items-center gap-x-4">
                        <a href="{{ route('panel.temas.index', ['editar' => $tema->id]) }}" class="{{ $boton }}">Editar</a>
                        @if ($total)
                            <a href="{{ $tema->enlace() }}" target="_blank" rel="noopener" class="{{ $boton }}">Ver</a>
                        @endif
                        <x-panel.borrar :accion="route('panel.temas.destroy', $tema)"
                            :pregunta="'¿Borrar el tema «' . $tema->nombre . '»? Sus columnas no se borran: quedan sin tema, y el enlace /tema/' . $tema->slug . ' deja de funcionar.'" />
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</x-panel>
