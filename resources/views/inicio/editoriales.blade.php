<x-sitio titulo="Editoriales" descripcion="La posición de El Pionero de Valparaíso sobre los problemas de la ciudad, número a número.">
    <x-portadilla titulo="Editoriales">Lo que piensa El Pionero, número a número.</x-portadilla>

    <div class="marco mt-10">
        <div class="grid gap-x-10 gap-y-10 border-t-2 border-tinta pt-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($editoriales as $editorial)
                <x-entrada :titulo="$editorial->titulo" :enlace="$editorial->enlace()" :antetitulo="$editorial->revista?->etiqueta()"
                    :extracto="\App\Support\Texto::extracto($editorial->contenido, 260)" />
            @empty
                <p class="text-xl text-gris">Todavía no hay editoriales publicadas.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
