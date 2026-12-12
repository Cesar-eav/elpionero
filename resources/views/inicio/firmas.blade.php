<x-sitio titulo="Quiénes escriben" descripcion="Vecinas, dirigentes, académicos y oficios del Puerto: las personas que escriben en El Pionero de Valparaíso.">
    <x-portadilla titulo="Quiénes escriben">
        {{ $firmas->count() }} personas y organizaciones han puesto su nombre para pensar un Valparaíso mejor.
    </x-portadilla>

    <div class="marco mt-10">
        <ul class="grid grid-cols-2 gap-x-5 gap-y-10 border-t-2 border-tinta pt-8 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($firmas as ['firma' => $firma, 'columnas' => $suyas])
                {{-- Sin ficha de columnista (Cable a Tierra), el nombre lleva a su columna --}}
                <li class="relative">
                    <x-retrato :firma="$firma" :ancho="480" class="aspect-[4/5] w-full text-6xl" />
                    <h2 class="mt-3 font-rotulo text-base font-bold leading-tight">
                        <a href="{{ $firma['enlace'] ?? $suyas->first()->enlace() }}" class="enlace-titular enlace-estirado">{{ $firma['nombre'] }}</a>
                    </h2>
                    @if ($firma['oficio'])
                        <p class="menor mt-1">{{ \App\Support\Texto::extracto($firma['oficio'], 80) }}</p>
                    @endif
                    <p class="mt-2 text-[1.0625rem] leading-snug">{{ $suyas->first()->titulo }}</p>
                </li>
            @endforeach
        </ul>

        <aside class="mt-16 flex flex-col items-start gap-5 bg-tinta p-6 text-papel sm:p-10 md:flex-row md:items-center md:justify-between">
            <p class="titular text-2xl sm:text-3xl">Aquí falta tu firma.</p>
            <x-quiero-escribir />
        </aside>
    </div>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
