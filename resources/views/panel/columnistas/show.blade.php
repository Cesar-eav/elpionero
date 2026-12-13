<x-panel :titulo="$columnista->nombre" :volver="['Volver a los columnistas', route('panel.columnistas.index')]">
    <x-slot:acciones>
        <a href="{{ $columnista->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a>
        <a href="{{ route('panel.columnistas.edit', $columnista) }}" class="boton-tinta">Editar</a>
    </x-slot:acciones>

    <div class="mb-10 flex max-w-3xl flex-col gap-6 border-y border-filete py-6 sm:flex-row">
        <x-retrato :firma="['nombre' => $columnista->nombre, 'foto' => $columnista->foto]" class="h-32 w-32 text-4xl" />
        <div class="min-w-0 space-y-3 [overflow-wrap:anywhere]">
            <div class="flex flex-wrap items-center gap-3">
                <x-panel.estado :valor="\App\Support\Columnistas::estadoCuenta($columnista)" />
                @if ($columnista->participa_proximo_numero)
                    <span class="rotulo">Próximo número</span>
                @endif
            </div>
            <p class="font-semibold">{{ $columnista->email ?: 'Sin correo' }}</p>
            @if ($columnista->user && $columnista->user->email !== \Illuminate\Support\Str::lower((string) $columnista->email))
                <p class="menor">Entra al sitio con {{ $columnista->user->email }}.</p>
            @endif
            <p class="whitespace-pre-line">{{ $columnista->bio ?: 'Sin biografía.' }}</p>
            @include('panel.columnistas._invitar')
        </div>
    </div>

    <section class="max-w-3xl">
        <x-encabezado titulo="Columnas" class="!mb-4" />
        @if ($columnas->isEmpty())
            <p class="text-gris">Todavía no tiene columnas enviadas.</p>
        @else
            <ul>
                @foreach ($columnas as $columna)
                    <li class="relative flex flex-wrap items-center justify-between gap-3 border-b border-filete py-3 hover:bg-pliego">
                        <div class="min-w-0 flex-1 [overflow-wrap:anywhere]">
                            <a href="{{ route('panel.columnas.show', $columna) }}" class="enlace-estirado font-bold">{{ $columna->titulo }}</a>
                            <span class="menor block">{{ $columna->revista?->titulo ?? 'Tema libre' }} · {{ \App\Support\Texto::fecha($columna->created_at, 'D MMM YYYY') }}</span>
                        </div>
                        <x-panel.estado :valor="$columna->estado" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-panel>
