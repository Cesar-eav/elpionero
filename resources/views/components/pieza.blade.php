{{--
    Página de lectura, común a columnas, Cable a Tierra, editoriales, entrevistas y notas: una sola columna de
    texto, sin barras laterales. Lo que sigue al texto invita a continuar leyendo.
--}}
@props([
    'modelo',               // para los comentarios y la fecha de actualización
    'titulo',
    'rotulo' => 'Columna',
    'enlace',
    'contenido',
    'bajada' => null,
    'tema' => null,
    'firmas' => [],
    'anteponer' => 'Por',   // «Por Fulana» o «Entrevista a Fulana»
    'fecha' => null,
    'foto' => null,
    'video' => null,
    'revista' => null,
    'capitular' => true,
    'claves' => [],         // ideas clave: recuadro antes del texto
    'datos' => 'OpinionNewsArticle',
])

@php
    use App\Support\{Imagen, Pindoor, Texto};

    $comentarios = $modelo instanceof \LakM\Commenter\Contracts\CommentableContract; // las notas no tienen
    $texto = Pindoor::enlazar(Texto::parrafos($contenido));
    $claves = array_values(array_filter((array) $claves));
    $descripcion = Texto::extracto($bajada ?: ($claves[0] ?? $contenido), 155);
    $fotoSocial = Imagen::url($foto ?: ($firmas[0]['foto'] ?? null), Imagen::SOCIAL);
    preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', (string) $video, $v);

    $schema = array_filter([
        '@type' => $datos,
        'headline' => Str::limit($titulo, 107),
        'description' => $descripcion,
        'url' => $enlace,
        'mainEntityOfPage' => $enlace,
        'datePublished' => $fecha?->toIso8601String(),
        'dateModified' => $modelo->updated_at?->toIso8601String(),
        'inLanguage' => 'es-CL',
        'articleSection' => $tema?->nombre,
        'image' => $fotoSocial ? [$fotoSocial] : null,
        'author' => array_map(fn ($f) => array_filter([
            '@type' => 'Person',
            'name' => $f['nombre'],
            'description' => $f['oficio'] ?? null,
            'url' => $f['enlace'] ?? null,
        ]), $anteponer === 'Por' ? array_filter($firmas, fn ($f) => empty($f['casa'])) : []) ?: [['@type' => 'Organization', 'name' => 'El Pionero de Valparaíso', 'url' => url('/')]],
        'publisher' => [
            '@type' => 'NewsMediaOrganization',
            'name' => 'El Pionero de Valparaíso',
            'url' => url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => asset('img/icono-192.png')],
        ],
    ]);
@endphp

<x-sitio :titulo="$titulo" :descripcion="$descripcion" :imagen="$fotoSocial" tipo="article" :canonica="$enlace" :datos="$schema">
    <x-slot:cabeza>
        @if ($comentarios)
            @commenterStyles
        @endif
        @if ($fecha)
            <meta property="article:published_time" content="{{ $fecha->toIso8601String() }}">
        @endif
    </x-slot:cabeza>

    <article>
        <header class="marco pt-10 md:pt-14">
            <div class="mx-auto max-w-columna">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <span class="rotulo">{{ $rotulo }}</span>
                    @if ($tema)
                        <a href="{{ $tema->enlace() }}" class="antetitulo py-1 hover:underline">{{ $tema->nombre }}</a>
                    @endif
                </div>

                <h1 class="titular mt-5 text-[2.125rem] sm:text-[2.75rem] md:text-[3.25rem]">{{ $titulo }}</h1>

                @if ($bajada)
                    <p class="mt-5 text-xl leading-snug text-gris md:text-2xl md:leading-snug">{{ $bajada }}</p>
                @endif

                @if ($firmas)
                    <ul class="mt-7 flex flex-col gap-4">
                        @foreach ($firmas as $firma)
                            <li class="flex items-center gap-4">
                                @if ($anteponer === 'Por' || ($firma['foto'] ?? null))
                                    <x-retrato :firma="$firma" class="h-20 w-16 text-2xl" />
                                @endif
                                <div class="min-w-0">
                                    <p class="font-rotulo text-lg font-bold leading-tight">
                                        {{ $loop->first ? $anteponer : '' }}
                                        @if ($firma['enlace'] ?? null)
                                            <a href="{{ $firma['enlace'] }}" class="underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">{{ $firma['nombre'] }}</a>
                                        @else
                                            {{ $firma['nombre'] }}
                                        @endif
                                    </p>
                                    @if ($firma['oficio'] ?? null)
                                        <p class="menor mt-1 !text-sm">{{ Str::limit(rtrim($firma['oficio'], '. '), 140) }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-7 flex flex-wrap items-center justify-between gap-4 border-y border-filete py-3">
                    <p class="menor !text-sm">
                        @if ($fecha)
                            <time datetime="{{ $fecha->toDateString() }}">{{ Texto::fecha($fecha) }}</time> ·
                        @endif
                        {{ Texto::minutos($contenido) }} min de lectura
                    </p>
                    <x-compartir :titulo="$titulo" :enlace="$enlace" />
                </div>
            </div>
        </header>

        @if ($v[1] ?? null)
            <div class="marco mt-8">
                <div class="mx-auto aspect-video max-w-4xl bg-tinta">
                    <iframe class="h-full w-full" src="https://www.youtube-nocookie.com/embed/{{ $v[1] }}" title="Video: {{ $titulo }}" loading="lazy"
                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>
        @elseif ($foto)
            <div class="marco mt-8">
                <img src="{{ Imagen::url($foto, 960) }}" srcset="{{ Imagen::srcset($foto) }}" sizes="(min-width: 960px) 56rem, 100vw" alt="" fetchpriority="high"
                    class="mx-auto max-h-[38rem] w-full max-w-4xl bg-pliego object-contain">
            </div>
        @endif

        <div class="marco mt-9">
            <div class="mx-auto max-w-columna">
                @if ($claves)
                    <aside aria-labelledby="ideas-clave" class="mb-9 border-y-2 border-tinta py-5">
                        <h2 id="ideas-clave" class="font-rotulo text-sm font-extrabold uppercase tracking-wider">Ideas clave</h2>
                        <ol class="mt-3">
                            @foreach ($claves as $idea)
                                <li class="flex gap-4 border-t border-filete py-3 first:border-t-0 first:pt-1 last:pb-0">
                                    <span class="font-rotulo text-lg font-extrabold leading-snug text-rojo-texto" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <span class="font-lectura text-lg leading-snug">{{ $idea }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </aside>
                @endif

                <div class="lectura {{ $capitular ? 'capitular' : '' }}">
                    {!! $texto['html'] !!}
                </div>

                <x-lugares-pindoor :lugares="$texto['lugares']" />

                @if ($revista)
                    <a href="{{ $revista->enlace() }}" class="group mt-10 flex items-center gap-5 bg-pliego p-4 transition-colors hover:bg-tinta hover:text-papel sm:p-5">
                        @if ($revista->portada)
                            <img src="{{ Imagen::url($revista->portada, 160) }}" alt="" loading="lazy" class="w-20 shrink-0 border border-filete">
                        @endif
                        <span class="min-w-0">
                            <span class="block font-rotulo text-sm font-semibold">Publicada en la revista · {{ $revista->etiqueta() }}</span>
                            <span class="titular mt-1 block text-xl !leading-tight group-hover:underline">{{ $revista->titulo }}</span>
                        </span>
                    </a>
                @endif

                <div class="mt-10 border-t-2 border-tinta pt-5">
                    <p class="font-rotulo font-bold">Si te hizo pensar, comparte</p>
                    <x-compartir :titulo="$titulo" :enlace="$enlace" class="mt-3" />
                </div>
            </div>
        </div>
    </article>

    {{ $slot }}

    <div class="mt-16"><x-suscripcion /></div>

    @if ($comentarios)
        <section class="marco mt-14" aria-label="Comentarios">
            <div class="mx-auto max-w-3xl bg-white p-4 sm:p-6">
                <x-commenter::index :model="$modelo" />
            </div>
        </section>

        @push('final')
            @commenterScripts
        @endpush
    @endif
</x-sitio>
