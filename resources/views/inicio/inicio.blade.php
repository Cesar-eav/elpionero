@php
    use App\Support\{Imagen, Pindoor, Texto};

    $principal = $columnas->first();
    $siguientes = $columnas->slice(1, 3);
    $recientes = $columnas->slice(4, 6);

    $datos = [
        '@type' => 'NewsMediaOrganization',
        'name' => 'El Pionero de Valparaíso',
        'alternateName' => 'La revista del Puerto',
        'url' => config('app.url'),
        'logo' => asset('img/icono-192.png'),
        'description' => 'Revista digital con columnas y miradas diversas sobre la ciudad puerto',
        'areaServed' => ['@type' => 'City', 'name' => 'Valparaíso'],
        'sameAs' => [
            'https://www.instagram.com/elpionerodevalparaiso/',
            'https://www.facebook.com/elpionerodv/',
            'https://x.com/elpionerovalpo',
        ],
        'subOrganization' => [
            '@type' => 'Organization',
            'name' => 'Pindoor',
            'url' => Pindoor::url(),
            'description' => 'Guía turística de Valparaíso: lugares, panoramas, rutas y experiencias',
        ],
    ];
@endphp

<x-sitio :datos="$datos" grande>

    {{-- LO ÚLTIMO --}}
    @if ($principal)
        @php $firmasPrincipal = $principal->firmas(); @endphp
        <section class="marco pt-8 lg:pt-10" aria-label="Lo último">
            <div class="grid gap-x-10 gap-y-10 lg:grid-cols-12">
                <article class="relative lg:col-span-8">
                    @if ($principal->foto())
                        <img src="{{ Imagen::url($principal->foto(), 960) }}" srcset="{{ Imagen::srcset($principal->foto()) }}" sizes="(min-width: 1024px) 50rem, 100vw" alt=""
                            fetchpriority="high" class="aspect-[3/2] w-full bg-pliego object-cover">
                    @endif
                    <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <span class="rotulo">{{ $principal->rotulo() }}</span>
                        @if ($principal->temaEfectivo())
                            <span class="antetitulo">{{ $principal->temaEfectivo()->nombre }}</span>
                        @endif
                    </div>
                    <h2 class="titular mt-3 text-[2rem] sm:text-[2.6rem] lg:text-[3.1rem]">
                        <a href="{{ $principal->enlace() }}" class="enlace-titular enlace-estirado">{{ $principal->titulo }}</a>
                    </h2>
                    <p class="mt-4 max-w-2xl text-xl leading-snug text-gris">{{ $principal->extracto(210) }}</p>
                    <div class="mt-5 flex items-center gap-3">
                        @if ($firmasPrincipal)
                            <x-retrato :firma="$firmasPrincipal[0]" class="h-14 w-12 text-lg" />
                        @endif
                        <div>
                            <p class="font-rotulo text-[0.9375rem] font-bold">{{ collect($firmasPrincipal)->pluck('nombre')->join(', ', ' y ') }}</p>
                            <p class="menor">{{ Texto::fecha($principal->fecha()) }} · {{ $principal->minutosLectura() }} min</p>
                        </div>
                    </div>
                </article>

                <div class="flex flex-col divide-y divide-filete border-t-2 border-tinta lg:col-span-4">
                    @foreach ($siguientes as $columna)
                        <article class="relative flex-1 py-6 first:pt-5 last:pb-0">
                            @if ($columna->foto())
                                <img src="{{ Imagen::url($columna->foto(), 480) }}" alt="" loading="lazy" class="float-right mb-2 ml-4 h-24 w-28 bg-pliego object-cover">
                            @endif
                            @if ($columna->temaEfectivo())
                                <p class="antetitulo mb-1.5">{{ $columna->temaEfectivo()->nombre }}</p>
                            @endif
                            <h3 class="titular text-[1.4375rem] !leading-[1.15]">
                                <a href="{{ $columna->enlace() }}" class="enlace-titular enlace-estirado">{{ $columna->titulo }}</a>
                            </h3>
                            <p class="mt-2 text-[1.0625rem] leading-snug text-gris">{{ $columna->extracto(150) }}</p>
                            <p class="mt-2.5 font-rotulo text-sm font-bold">{{ collect($columna->firmas())->pluck('nombre')->join(', ', ' y ') }}</p>
                            <p class="menor mt-0.5">{{ Texto::fecha($columna->fecha(), 'D MMM YYYY') }} · {{ $columna->minutosLectura() }} min</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- MÁS COLUMNAS --}}
    @if ($recientes->isNotEmpty())
        <section class="marco mt-16 lg:mt-20">
            <x-encabezado titulo="Columnas" :enlace="url('columnas')" :texto="'Ver las ' . $columnas->count() . ' columnas'" />
            <div class="grid gap-x-8 gap-y-9 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($recientes as $columna)
                    <x-tarjeta-columna :columna="$columna" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- LA CAUSA --}}
    <section class="mt-20 bg-tinta text-papel" aria-labelledby="causa">
        <div class="marco grid gap-x-16 gap-y-10 py-14 lg:grid-cols-12 lg:py-20">
            <div class="lg:col-span-7">
                <h2 id="causa" class="titular text-[2.6rem] sm:text-6xl lg:text-7xl">¡Menos postales, más realidad!</h2>
                <div class="mt-6 h-2 w-40 bg-sol"></div>
            </div>
            <div class="lg:col-span-5 lg:pt-2">
                <p class="text-xl leading-relaxed">El Pionero nace como un esfuerzo ciudadano para que Valparaíso se vuelva a levantar. Vecinas, dirigentes, académicos y oficios del Puerto escriben sobre lo que nos aqueja y, sobre todo, sobre cómo se soluciona.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <x-quiero-escribir />
                    <a href="{{ url('nosotros') }}" class="boton-sobre-tinta">Conoce el proyecto</a>
                </div>
            </div>
            <dl class="grid grid-cols-3 gap-4 border-t border-white/30 pt-6 lg:col-span-12">
                @foreach ([[$columnas->count(), 'columnas publicadas'], [$firmas->count(), 'personas han escrito'], [$totalNumeros, 'números y especiales']] as [$cifra, $texto])
                    <div class="flex flex-col-reverse justify-end">
                        <dt class="font-rotulo text-[0.8125rem] font-semibold leading-snug sm:text-base">{{ $texto }}</dt>
                        <dd class="font-lectura text-5xl font-semibold leading-none text-sol sm:text-6xl">{{ $cifra }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- EL ÚLTIMO NÚMERO --}}
    @if ($numero)
        <section class="bg-pliego py-14 lg:py-20" aria-labelledby="numero">
            <div class="marco grid gap-x-14 gap-y-10 lg:grid-cols-12">
                @if ($numero->portada)
                    <a href="{{ $numero->enlace() }}" class="mx-auto block w-full max-w-sm lg:col-span-5 lg:max-w-none">
                        <img src="{{ Imagen::url($numero->portada, 960) }}" srcset="{{ Imagen::srcset($numero->portada, 960) }}" sizes="(min-width: 1024px) 30rem, 24rem" loading="lazy"
                            alt="Portada de la revista {{ $numero->etiqueta() }}" class="w-full border border-filete bg-white">
                    </a>
                @endif
                <div class="{{ $numero->portada ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                    <p class="rotulo">La revista · {{ $numero->etiqueta() }}</p>
                    <h2 id="numero" class="titular mt-4 text-4xl lg:text-[3.1rem]"><a href="{{ $numero->enlace() }}" class="enlace-titular">{{ $numero->titulo }}</a></h2>
                    @if ($numero->descripcion)
                        <p class="mt-4 text-lg leading-snug text-gris">{{ Texto::extracto($numero->descripcion, 260) }}</p>
                    @endif

                    <ol class="mt-7 divide-y divide-filete border-y border-filete">
                        @foreach ($numero->articulosPublicados->sortBy('id') as $articulo)
                            <li class="relative flex items-center gap-4 py-3.5">
                                <x-retrato :firma="$articulo->firmas()[0] ?? []" class="h-14 w-12 text-lg" />
                                <div class="min-w-0">
                                    <h3 class="text-xl font-semibold leading-tight"><a href="{{ $articulo->enlace() }}" class="enlace-titular enlace-estirado">{{ $articulo->titulo }}</a></h3>
                                    <p class="menor mt-0.5 font-semibold">{{ $articulo->columnista?->nombre }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <div class="mt-7 flex flex-wrap gap-3">
                        @if ($numero->pdf)
                            <a href="{{ $numero->enlacePdf() }}" target="_blank" rel="noopener" class="boton-tinta"><x-icono nombre="leer" class="h-4 w-4" /> Leer la revista</a>
                            <a href="{{ $numero->enlacePdf('download') }}" class="boton-linea"><x-icono nombre="descargar" class="h-4 w-4" /> Descargar PDF</a>
                        @endif
                        <a href="{{ url('revistas-lista') }}" class="boton underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Números anteriores</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- TEMAS --}}
    @if ($temas->isNotEmpty())
        <section class="marco mt-16 lg:mt-20">
            <x-encabezado titulo="Los frentes de la ciudad" :enlace="url('temas')" texto="Todos los temas" />
            <ul class="grid gap-x-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($temas as ['tema' => $tema, 'total' => $total, 'ultima' => $ultima])
                    <li class="relative border-b border-filete py-5">
                        <div class="flex items-baseline justify-between gap-4">
                            <h3 class="titular text-[1.75rem]"><a href="{{ $tema->enlace() }}" class="enlace-titular enlace-estirado">{{ $tema->nombre }}</a></h3>
                            <p class="menor shrink-0">{{ $total }} {{ $total === 1 ? 'columna' : 'columnas' }}</p>
                        </div>
                        <p class="mt-1.5 text-[1.0625rem] leading-snug text-gris">Lo último: {{ $ultima->titulo }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- QUIÉNES ESCRIBEN --}}
    @php $conFoto = $firmas->filter(fn ($f) => $f['foto'])->take(12); @endphp
    @if ($conFoto->isNotEmpty())
        <section class="marco mt-16 lg:mt-20">
            <x-encabezado titulo="Quiénes escriben" :enlace="url('firmas')" :texto="'Las ' . $firmas->count() . ' firmas'" />
            <ul class="grid grid-cols-3 gap-x-4 gap-y-6 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($conFoto as $firma)
                    <li class="relative {{ $loop->index >= 9 ? 'hidden sm:block' : '' }}">
                        <x-retrato :firma="$firma" :ancho="480" class="aspect-[4/5] w-full" />
                        <p class="mt-2 font-rotulo text-sm font-bold leading-tight">
                            @if ($firma['enlace'])
                                <a href="{{ $firma['enlace'] }}" class="enlace-titular enlace-estirado">{{ $firma['nombre'] }}</a>
                            @else
                                {{ $firma['nombre'] }}
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ENTREVISTA Y EDITORIAL --}}
    <div class="marco mt-16 grid gap-x-14 gap-y-14 lg:mt-20 lg:grid-cols-12">
        @if ($entrevista)
            <section class="lg:col-span-7">
                <x-encabezado titulo="Entrevista" :enlace="url('entrevistas')" texto="Todas las entrevistas" />
                <article class="relative grid gap-5 sm:grid-cols-2">
                    @if ($entrevista->foto())
                        <img src="{{ Imagen::url($entrevista->foto(), 480) }}" alt="" loading="lazy" class="aspect-[4/3] w-full bg-pliego object-cover">
                    @endif
                    <div>
                        <h3 class="titular text-[1.75rem]"><a href="{{ $entrevista->enlace() }}" class="enlace-titular enlace-estirado">{{ $entrevista->titulo }}</a></h3>
                        <p class="mt-3 font-rotulo text-[0.9375rem] font-bold">{{ $entrevista->entrevistado }}</p>
                        <p class="menor mt-1">{{ $entrevista->cargo }}</p>
                    </div>
                </article>
            </section>
        @endif
        @if ($editorial)
            <section class="lg:col-span-5">
                <x-encabezado titulo="Editorial" :enlace="url('editoriales')" texto="Todas" />
                <article class="relative">
                    <h3 class="titular text-[1.75rem]"><a href="{{ $editorial->enlace() }}" class="enlace-titular enlace-estirado">{{ $editorial->titulo }}</a></h3>
                    <p class="mt-3 text-lg leading-snug text-gris">{{ Texto::extracto($editorial->contenido, 190) }}</p>
                    @if ($editorial->revista)
                        <p class="menor mt-3">{{ $editorial->revista->etiqueta() }}</p>
                    @endif
                </article>
            </section>
        @endif
    </div>

    <div class="mt-16 lg:mt-20"><x-suscripcion /></div>

    {{-- EN LA CIUDAD: denuncias ciudadanas y panoramas de Pindoor --}}
    @if ($denuncias->isNotEmpty() || $panoramas)
        <div class="marco mt-14 grid gap-x-14 gap-y-12 lg:grid-cols-2">
            @if ($denuncias->isNotEmpty())
                <section aria-labelledby="denuncias-titulo">
                    <div class="flex items-baseline justify-between gap-4 border-b border-tinta pb-2">
                        <h2 id="denuncias-titulo" class="font-rotulo text-sm font-bold">Denuncias ciudadanas</h2>
                        <a href="{{ url('denuncias') }}" class="py-1 font-rotulo text-sm font-semibold underline decoration-rojo underline-offset-4">Ver todas</a>
                    </div>
                    <ul class="divide-y divide-filete">
                        @foreach ($denuncias as $denuncia)
                            <li><a href="{{ route('denuncia.show', $denuncia) }}" class="enlace-titular block py-3 text-lg leading-snug">{{ $denuncia->titulo }}<span class="menor block no-underline">{{ $denuncia->ubicacion }}</span></a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($panoramas)
                <section aria-labelledby="panoramas-pindoor">
                    <div class="flex items-baseline justify-between gap-4 border-b border-tinta pb-2">
                        <h2 id="panoramas-pindoor" class="font-rotulo text-sm font-bold">Panoramas en Valparaíso, en <a href="{{ Pindoor::url() }}" target="_blank" rel="noopener" class="underline decoration-rojo underline-offset-4">Pindoor</a></h2>
                        <a href="{{ Pindoor::url('panoramas/hoy') }}" target="_blank" rel="noopener" class="shrink-0 py-1 font-rotulo text-sm font-semibold underline decoration-rojo underline-offset-4">Qué hacer hoy</a>
                    </div>
                    <ul class="divide-y divide-filete">
                        @foreach ($panoramas as $panorama)
                            <li><a href="{{ $panorama['url'] }}" target="_blank" rel="noopener" class="enlace-titular block py-3 text-lg leading-snug">{{ $panorama['titulo'] }}<span class="menor block">{{ $panorama['resumen'] }}</span></a></li>
                        @endforeach
                    </ul>
                    <a href="{{ Pindoor::url('panoramas/fin-de-semana') }}" target="_blank" rel="noopener" class="inline-block py-2 font-rotulo text-sm font-semibold underline decoration-rojo underline-offset-4">Panoramas para este fin de semana en Valparaíso</a>
                </section>
            @endif
        </div>
    @endif
</x-sitio>
