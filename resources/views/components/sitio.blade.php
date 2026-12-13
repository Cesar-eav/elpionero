{{--
    Layout de todas las páginas públicas. Reúne lo que antes se copiaba en cada vista: metadatos, tarjeta
    para compartir, datos estructurados, Clarity, cabecera y pie.
--}}
@props([
    'titulo' => null,
    'descripcion' => 'La revista del Puerto: columnas y miradas diversas para que Valparaíso se vuelva a levantar.',
    'imagen' => null,       // dirección completa de la foto para compartir
    'tipo' => 'website',
    'canonica' => null,
    'datos' => null,        // datos estructurados (array de schema.org)
    'grande' => false,      // cabecera grande: solo la portada
    'noIndexar' => false,
    'medir' => true,        // false: sin Clarity (páginas con datos de acceso en la dirección)
])

@php
    $nombre = 'El Pionero de Valparaíso';
    $tituloCompleto = $titulo ? "{$titulo} · {$nombre}" : "{$nombre} · La revista del Puerto";
    $direccion = $canonica ?? url()->current();
    $imagen ??= asset('img/compartir.jpg');
@endphp

<!DOCTYPE html>
<html lang="es-CL">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tituloCompleto }}</title>
    <meta name="description" content="{{ $descripcion }}">
    <link rel="canonical" href="{{ $direccion }}">
    @if ($noIndexar)
        <meta name="robots" content="noindex">
    @endif

    <meta property="og:site_name" content="{{ $nombre }}">
    <meta property="og:locale" content="es_CL">
    <meta property="og:type" content="{{ $tipo }}">
    <meta property="og:url" content="{{ $direccion }}">
    <meta property="og:title" content="{{ $titulo ?? $nombre }}">
    <meta property="og:description" content="{{ $descripcion }}">
    <meta property="og:image" content="{{ $imagen }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@elpionerovalpo">

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16">
    <link rel="icon" href="{{ asset('img/icono-192.png') }}" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('img/icono-192.png') }}">
    <meta name="theme-color" content="#111111">

    @vite(['resources/css/sitio.css', 'resources/js/sitio.js'])
    {{ $cabeza ?? '' }}

    @if ($datos)
        <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org'] + $datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif

    @if ($medir && app()->environment('production'))
        <script>
            (function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","rsqwi6wyvd");
        </script>
    @endif
</head>

<body class="sitio">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:bg-sol focus:px-4 focus:py-3 focus:font-rotulo focus:font-bold focus:text-tinta">Saltar al contenido</a>

    <x-cabecera :grande="$grande" />

    <main id="contenido" tabindex="-1" class="focus:outline-none">
        {{ $slot }}
    </main>

    <x-pie />
    @stack('final')
</body>

</html>
