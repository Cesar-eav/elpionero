@php
    $equipo = [
        [
            'nombre' => 'Macarena Gómez Acevedo',
            'foto' => 'maca.jpeg',
            'linkedin' => 'https://www.linkedin.com/in/macarena-g%C3%B3mez-acevedo-010828b8/',
            'bio' => [
                'Oriunda de Playa Ancha y residente actual de Cerro Delicias, arquitecta de la Universidad de Valparaíso, socia de la Agrupación de Usuarios y Usuarias de Ascensores de Ascenval y del Colegio de Arquitectos de Valparaíso.',
                'Desde mi trabajo como arquitecta, me mueve comprender el fenómeno social de las comunidades y cómo estas construyen y transforman las ciudades. Creo en un urbanismo que nace de la participación y el compromiso ciudadano, capaz de construir territorios plenos y justos.',
                'Mi motivación es aportar a que Valparaíso recupere su esplendor, fortaleciendo su identidad y proyectándola hacia un futuro inclusivo y sostenible, respetando su valor patrimonial, incorporando innovación y tecnología con una visión de largo plazo.',
                'Lo que me impulsa a trabajar en El Pionero de Valparaíso es generar un espacio de diálogo para dar voz y escuchar a las comunidades, y construir en conjunto un mejor Valparaíso.',
            ],
        ],
        [
            'nombre' => 'César Andrade Valdebenito',
            'foto' => 'Cesar.jpg',
            'linkedin' => 'https://www.linkedin.com/in/cesar-andrade-chile/',
            'bio' => [
                'Actualmente vivo en cerro Cordillera. Llegué a Valparaíso el año 2013 al cerro Las Cañas. En el primer trabajo que conseguí me tocó conocer muchos cerros de la ciudad, especialmente las partes altas.',
                'De a poco me fui encantando con Valparaíso al mismo tiempo que me frustraba. Decidí que algo tenía que hacer y entré al Colectivo Acción Valparaíso, desde el cual nació la idea de generar un grupo de presión para recuperar los ascensores de la ciudad, lo que posteriormente se transformó en ASCENVAL el 2021, agrupación de la cual fui presidente hasta 2024.',
                'Hoy estoy embarcado en El Pionero de Valparaíso, un espacio de debate que aporte a la ciudad con soluciones.',
            ],
        ],
    ];
@endphp

<x-sitio titulo="Nosotros" descripcion="El Pionero de Valparaíso nace como un esfuerzo ciudadano por abordar los desafíos de la ciudad puerto, con voces diversas y propuestas concretas.">
    <section class="bg-tinta text-papel">
        <div class="marco py-14 lg:py-24">
            <h1 class="titular max-w-4xl text-[2.75rem] sm:text-7xl lg:text-8xl">¡Menos postales, más realidad!</h1>
            <div class="mt-8 h-2 w-40 bg-sol"></div>
        </div>
    </section>

    <section class="marco mt-12 lg:mt-16">
        <div class="lectura mx-auto max-w-columna">
            <p class="text-[1.25em] font-medium leading-snug">El Pionero de Valparaíso nace como un esfuerzo ciudadano por abordar los desafíos que enfrenta nuestra querida ciudad puerto. Cansados de la retórica vacía y las soluciones superficiales, buscamos ser un catalizador para el debate profundo y la propuesta de ideas concretas que realmente impacten en la calidad de vida de sus habitantes.</p>
            <p>Creemos firmemente en el potencial de Valparaíso, en su riqueza cultural, su historia y su gente. Sin embargo, reconocemos los problemas que nos aquejan: el descuido de los espacios públicos, el transporte público, el deterioro del patrimonio, el empleo precario y muchos otros. Nuestra revista se dedica a explorar estos temas con rigor, buscando voces diversas y, sobre todo, enfocándonos en las posibles vías de solución.</p>
            <p>Con la convicción de que <strong>un cambio de rumbo es esencial para construir un camino de progreso que traiga calidad de vida</strong>, aspiramos a ser un espacio donde las ideas se traduzcan en acciones concretas. Invitamos a expertos y académicos, a líderes comunitarios y a la voz de cada habitante de Valparaíso a unirse a este diálogo constructivo para edificar colectivamente un futuro más próspero y equitativo para nuestra querida ciudad.</p>
        </div>
    </section>

    <section class="marco mt-16 lg:mt-20">
        <x-encabezado titulo="El equipo" :enlace="url('firmas')" texto="Quiénes escriben" />
        <div class="grid gap-x-14 gap-y-14 lg:grid-cols-2">
            @foreach ($equipo as $persona)
                <article>
                    <div class="flex items-end gap-5">
                        <x-retrato :firma="$persona" :ancho="480" class="aspect-[4/5] w-36 text-6xl sm:w-48" />
                        <div>
                            <h2 class="titular text-[1.75rem] sm:text-4xl">{{ $persona['nombre'] }}</h2>
                            <a href="{{ $persona['linkedin'] }}" target="_blank" rel="noopener" class="mt-2 inline-block py-1.5 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">LinkedIn<span class="sr-only"> de {{ $persona['nombre'] }}</span></a>
                        </div>
                    </div>
                    <div class="mt-6 space-y-4 text-lg leading-relaxed">
                        @foreach ($persona['bio'] as $parrafo)
                            <p>{{ $parrafo }}</p>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section id="contacto" class="marco mt-16 scroll-mt-6 lg:mt-20">
        <div class="grid gap-px bg-filete md:grid-cols-3">
            <div class="flex flex-col items-start bg-pliego p-6 sm:p-8">
                <h2 class="titular text-2xl">Escribe con nosotros</h2>
                <p class="mb-6 mt-2 text-lg leading-snug text-gris">Si algo de la ciudad te preocupa y tienes una idea para mejorarlo, queremos leerte.</p>
                <div class="mt-auto"><x-quiero-escribir /></div>
            </div>
            <div class="flex flex-col items-start bg-pliego p-6 sm:p-8">
                <h2 class="titular text-2xl">Apóyanos</h2>
                <p class="mb-6 mt-2 text-lg leading-snug text-gris">El Pionero se sostiene con el aporte de quienes lo leen.</p>
                <a href="{{ route('aportes') }}" class="boton-verde mt-auto"><x-icono nombre="corazon" class="h-4 w-4" /> Hacer un aporte</a>
            </div>
            <div class="flex flex-col items-start bg-pliego p-6 sm:p-8">
                <h2 class="titular text-2xl">Contacto</h2>
                <p class="mb-6 mt-2 text-lg leading-snug text-gris">Para cartas, correcciones y propuestas.</p>
                <a href="mailto:coordinacionelpionero@gmail.com" class="mt-auto break-all py-2 font-rotulo text-[0.9375rem] font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">coordinacionelpionero@gmail.com</a>
            </div>
        </div>
    </section>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
