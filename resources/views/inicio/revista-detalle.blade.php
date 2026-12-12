@php
    use App\Support\{Imagen, Texto};

    $descripcion = Texto::extracto($revista->descripcion, 155)
        ?: "{$revista->etiqueta()} de El Pionero de Valparaíso, con {$columnas->count()} columnas sobre la ciudad.";
    $datos = array_filter([
        '@type' => 'PublicationIssue',
        'name' => $revista->titulo,
        'issueNumber' => $revista->numero,
        'datePublished' => $revista->fecha_publicacion?->toDateString(),
        'url' => $revista->enlace(),
        'image' => Imagen::url($revista->portada, 960),
        'isPartOf' => ['@type' => 'Periodical', 'name' => 'El Pionero de Valparaíso', 'url' => url('/')],
    ]);
@endphp

<x-sitio :titulo="$revista->titulo" :descripcion="$descripcion" :imagen="Imagen::url($revista->portada, Imagen::SOCIAL)" :canonica="$revista->enlace()" :datos="$datos">
    <section class="bg-pliego">
        <div class="marco grid gap-x-14 gap-y-9 py-10 md:grid-cols-12 md:py-14">
            <div class="md:col-span-5">
                @if ($revista->pdf)
                    <a href="{{ $revista->enlacePdf() }}" target="_blank" rel="noopener" class="mx-auto block max-w-sm md:max-w-none" aria-label="Leer la revista en PDF">
                        <x-portada :revista="$revista" :ancho="960" sizes="(min-width: 768px) 30rem, 24rem" prioridad />
                    </a>
                @else
                    <div class="mx-auto max-w-sm md:max-w-none"><x-portada :revista="$revista" :ancho="960" sizes="(min-width: 768px) 30rem, 24rem" prioridad /></div>
                @endif
            </div>
            <div class="md:col-span-7">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <p class="rotulo">La revista · {{ $revista->etiqueta() }}</p>
                    @if ($revista->tema)
                        <a href="{{ $revista->tema->enlace() }}" class="antetitulo py-1 hover:underline">{{ $revista->tema->nombre }}</a>
                    @endif
                </div>
                <h1 class="titular mt-5 text-[2.25rem] sm:text-5xl lg:text-6xl">{{ $revista->titulo }}</h1>
                @if ($revista->descripcion)
                    <div class="mt-5 space-y-3 text-xl leading-snug text-gris">{!! Texto::parrafos('<p>' . e($revista->descripcion) . '</p>') !!}</div>
                @endif

                <div class="mt-7 flex flex-wrap gap-3">
                    @if ($revista->pdf)
                        <a href="{{ $revista->enlacePdf() }}" target="_blank" rel="noopener" class="boton-tinta"><x-icono nombre="leer" class="h-4 w-4" /> Leer la revista</a>
                        <a href="{{ $revista->enlacePdf('download') }}" class="boton-linea"><x-icono nombre="descargar" class="h-4 w-4" /> Descargar PDF</a>
                    @endif
                </div>
                <x-compartir :titulo="$revista->titulo" :enlace="$revista->enlace()" class="mt-6" />

                @if ($revista->editorial)
                    <article class="relative mt-9 border-t-2 border-tinta pt-5">
                        <p class="antetitulo mb-1.5">Editorial</p>
                        <h2 class="titular text-2xl sm:text-[1.75rem]"><a href="{{ $revista->editorial->enlace() }}" class="enlace-titular enlace-estirado">{{ $revista->editorial->titulo }}</a></h2>
                        <p class="mt-2 text-lg leading-snug text-gris">{{ Texto::extracto($revista->editorial->contenido, 230) }}</p>
                    </article>
                @endif
            </div>
        </div>
    </section>

    @if ($columnas->isNotEmpty())
        <section class="marco mt-14">
            <x-encabezado titulo="En este número" />
            <div class="grid gap-x-8 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($columnas as $columna)
                    <x-tarjeta-columna :columna="$columna" :tema="false" extracto />
                @endforeach
            </div>
        </section>
    @endif

    @if ($anterior || $siguiente)
        <nav aria-label="Otros números" class="marco mt-16">
            <div class="grid border-y-2 border-tinta sm:grid-cols-2 sm:divide-x sm:divide-filete">
                @foreach (['Número anterior' => $anterior, 'Número siguiente' => $siguiente] as $texto => $otra)
                    @if ($otra)
                        <a href="{{ $otra->enlace() }}" class="group flex items-center gap-5 py-5 {{ $loop->last ? 'sm:col-start-2 sm:pl-8' : 'sm:pr-8' }}">
                            <span class="w-16 shrink-0">
                                @if ($otra->portada)
                                    <img src="{{ Imagen::url($otra->portada, 160) }}" alt="" loading="lazy" class="w-full border border-filete">
                                @else
                                    <span class="flex aspect-[11/13] items-center justify-center bg-tinta font-gotica text-2xl text-papel" aria-hidden="true">{{ $otra->numero }}</span>
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="menor block font-semibold">{{ $texto }} · {{ $otra->etiqueta() }}</span>
                                <span class="titular mt-1 block text-xl !leading-tight decoration-rojo decoration-2 underline-offset-4 group-hover:underline">{{ $otra->titulo }}</span>
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
            <a href="{{ url('revistas-lista') }}" class="mt-4 inline-block py-2 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Todos los números</a>
        </nav>
    @endif

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
