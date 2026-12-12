<x-sitio titulo="Juegos" descripcion="Pasatiempos porteños de El Pionero: sopa de letras, trivia y Portle, para poner a prueba cuánto sabes de Valparaíso.">
    <x-portadilla titulo="Juegos">Pasatiempos para poner a prueba cuánto sabes de Valparaíso. Están en versión de prueba y pueden tener errores.</x-portadilla>

    <div class="marco mt-10">
        <ul class="border-t-2 border-tinta">
            @foreach ([
                ['Sopa de letras', 'Encuentra ascensores, cerros, plazas y calles escondidos en la cuadrícula.', route('juegos.sopa-letras')],
                ['El Pionero pregunta', 'Trivia sobre la historia, la cultura y la actualidad del Puerto.', route('juegos.trivia')],
                ['Portle', 'Adivina la palabra porteña en seis intentos.', route('juegos.portle')],
            ] as [$nombre, $texto, $enlace])
                <li class="relative flex flex-col gap-x-10 gap-y-2 border-b border-filete py-7 md:flex-row md:items-baseline">
                    <h2 class="titular text-3xl md:w-96 md:shrink-0 md:text-4xl"><a href="{{ $enlace }}" class="enlace-titular enlace-estirado">{{ $nombre }}</a></h2>
                    <p class="text-xl leading-snug text-gris">{{ $texto }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</x-sitio>
