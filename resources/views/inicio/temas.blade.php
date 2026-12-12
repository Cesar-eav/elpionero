<x-sitio titulo="Temas" descripcion="Los frentes de Valparaíso, columna por columna: ascensores, patrimonio, espacio público, transporte, reactivación, gestión municipal y basura.">
    <x-portadilla titulo="Los frentes de la ciudad">
        Las columnas de El Pionero, ordenadas por el problema de la ciudad que buscan resolver.
    </x-portadilla>

    <div class="marco mt-10">
        @forelse ($temas as ['tema' => $tema, 'total' => $total, 'columnas' => $lista])
            <section class="grid gap-x-12 gap-y-6 border-t-2 border-tinta py-10 lg:grid-cols-12" aria-labelledby="tema-{{ $tema->id }}">
                <div class="lg:col-span-4">
                    <h2 id="tema-{{ $tema->id }}" class="titular text-4xl"><a href="{{ $tema->enlace() }}" class="enlace-titular">{{ $tema->nombre }}</a></h2>
                    <p class="mt-3 text-lg leading-snug text-gris">{{ $tema->descripcion }}</p>
                    <a href="{{ $tema->enlace() }}" class="mt-3 inline-block py-2 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">
                        {{ $total === 1 ? 'Ver la columna' : "Ver las {$total} columnas" }}<span class="sr-only"> de {{ $tema->nombre }}</span>
                    </a>
                </div>
                <div class="grid gap-x-8 gap-y-8 md:grid-cols-2 lg:col-span-8">
                    @foreach ($lista->take(2) as $columna)
                        <x-tarjeta-columna :columna="$columna" :tema="false" extracto />
                    @endforeach
                </div>
            </section>
        @empty
            <p class="border-t-2 border-tinta pt-8 text-xl">Pronto vas a encontrar aquí las columnas por tema. Mientras tanto, <a href="{{ url('columnas') }}" class="underline decoration-rojo decoration-2 underline-offset-4">revisa todas las columnas</a>.</p>
        @endforelse
    </div>

    <div class="mt-10"><x-suscripcion /></div>
</x-sitio>
