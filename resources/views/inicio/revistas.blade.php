<x-sitio titulo="La revista" descripcion="Todos los números de El Pionero de Valparaíso, para leer en línea o descargar en PDF: un problema de la ciudad por edición.">
    <x-portadilla titulo="La revista">
        Cada número toma un problema de Valparaíso y reúne miradas para resolverlo. Se puede leer aquí o descargar en PDF.
    </x-portadilla>

    <div class="marco mt-10">
        <ul class="grid grid-cols-2 gap-x-5 gap-y-12 border-t-2 border-tinta pt-8 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-8">
            @foreach ($revistas as $revista)
                <li class="relative flex flex-col">
                    <x-portada :revista="$revista" :prioridad="$loop->index < 2" />
                    <p class="menor mt-4 font-semibold">{{ $revista->etiqueta() }}</p>
                    <h2 class="titular mt-1 text-xl !leading-[1.15] sm:text-[1.4375rem]">
                        <a href="{{ $revista->enlace() }}" class="enlace-titular enlace-estirado">{{ $revista->titulo }}</a>
                    </h2>
                    <p class="menor mt-2">
                        {{ collect([
                            $revista->articulos_publicados_count ? $revista->articulos_publicados_count . ' ' . ($revista->articulos_publicados_count === 1 ? 'columna' : 'columnas') : null,
                            $revista->pdf ? 'PDF' : null,
                        ])->filter()->join(' · ') }}
                    </p>
                </li>
            @endforeach
        </ul>

        @if ($revistas->isEmpty())
            <p class="text-xl text-gris">Todavía no hay números publicados.</p>
        @endif

        <aside class="mt-16 flex flex-col items-start gap-5 bg-tinta p-6 text-papel sm:p-10 md:flex-row md:items-center md:justify-between">
            <p class="titular text-2xl sm:text-3xl">El próximo número también se escribe entre todos.</p>
            <x-quiero-escribir />
        </aside>
    </div>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
