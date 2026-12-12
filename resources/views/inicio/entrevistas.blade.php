<x-sitio titulo="Entrevistas" descripcion="Conversaciones con quienes trabajan por recuperar Valparaíso.">
    <x-portadilla titulo="Entrevistas">Conversaciones con quienes trabajan por recuperar Valparaíso.</x-portadilla>

    <div class="marco mt-10">
        <div class="grid gap-x-10 gap-y-12 border-t-2 border-tinta pt-8 md:grid-cols-2">
            @forelse ($entrevistas as $entrevista)
                <x-entrada :titulo="$entrevista->titulo" :enlace="$entrevista->enlace()" :foto="$entrevista->foto()" :extracto="\App\Support\Texto::extracto($entrevista->contenido, 200)"
                    :firma="$entrevista->entrevistado" :menor="$entrevista->cargo" />
            @empty
                <p class="text-xl text-gris">Todavía no hay entrevistas publicadas.</p>
            @endforelse
        </div>
        {{ $entrevistas->links('components.paginacion') }}
    </div>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
