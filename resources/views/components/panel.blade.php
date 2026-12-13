{{--
    Layout del panel (/panel) y del área de columnistas. El menú sale de App\Support\Panel según el rol.

    <x-panel titulo="Noticias">
        <x-slot:acciones><a href="…" class="boton-rojo">Nueva noticia</a></x-slot:acciones>
        …
    </x-panel>

    `volver` es [texto, dirección] y va sobre el título en los formularios. Los avisos de
    with('status', …) y el resumen de errores (de todas las bolsas) salen solos; `falla` es su encabezado.
--}}
@props(['titulo', 'volver' => null, 'intro' => null, 'falla' => 'No se guardó. Revisa lo siguiente:'])

@php
    $usuario = auth()->user();
    $menu = \App\Support\Panel::menu($usuario);
    $errores = collect($errors->getBags())->flatMap(fn ($bolsa) => $bolsa->all())->unique();
@endphp

<!DOCTYPE html>
<html lang="es-CL">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titulo }} · {{ $usuario->esAdmin() ? 'Panel' : 'Escritorio' }} de El Pionero</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16">
    <link rel="icon" href="{{ asset('img/icono-192.png') }}" type="image/png" sizes="192x192">
    <meta name="theme-color" content="#111111">
    @vite(['resources/css/sitio.css', 'resources/js/sitio.js', 'resources/js/panel.js'])
    {{ $cabeza ?? '' }}
</head>

<body class="sitio !font-rotulo text-[0.9375rem]">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:bg-sol focus:px-4 focus:py-3 focus:font-bold focus:text-tinta">Saltar al contenido</a>

    {{-- Fijo al bajar. En pantallas grandes la barra de arriba (3.5rem) se va con el texto y quedan las secciones --}}
    <header class="sticky top-0 z-40 border-b-4 border-rojo bg-tinta text-papel lg:-top-14">
        <div class="marco flex min-h-[3.5rem] items-center gap-x-5">
            <a href="{{ $menu[0]['enlace'] }}" class="flex min-w-0 flex-1 items-center gap-2.5">
                <img src="{{ asset('img/barco.webp') }}" alt="" width="320" height="316" class="h-9 w-9 shrink-0">
                <span class="font-gotica text-2xl leading-none">El Pionero</span>
                <span class="hidden text-sm font-semibold text-sol sm:block">{{ $usuario->esAdmin() ? 'Panel del equipo' : 'Escritorio de columnistas' }}</span>
            </a>
            <a href="{{ route('profile.edit') }}" title="Mi cuenta" class="hidden min-h-[2.75rem] max-w-[12rem] items-center text-sm underline-offset-4 hover:underline md:flex"><span class="truncate">{{ $usuario->name }}</span></a>
            <a href="{{ route('inicio') }}" target="_blank" rel="noopener" class="hidden min-h-[2.75rem] items-center text-sm font-semibold underline-offset-4 hover:underline sm:flex">Ver el sitio</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="min-h-[2.75rem] text-sm font-semibold underline-offset-4 hover:underline">Salir</button>
            </form>
            <button type="button" data-alterna aria-controls="menu-panel" aria-expanded="false" class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center lg:hidden">
                <x-icono nombre="menu" class="h-7 w-7" />
                <span class="sr-only">Menú</span>
            </button>
        </div>

        <nav id="menu-panel" hidden aria-label="Panel" class="absolute inset-x-0 top-full max-h-[calc(100dvh-100%)] overflow-y-auto overscroll-contain border-b-4 border-t border-b-rojo border-t-papel/25 bg-tinta lg:static lg:!block lg:max-h-none lg:border-b-0">
            <ul class="marco grid grid-cols-2 gap-x-4 py-2 text-sm font-semibold lg:flex lg:flex-wrap lg:py-0 lg:text-[0.8125rem]">
                @foreach ($menu as $item)
                    <li>
                        <a href="{{ $item['enlace'] }}" @if ($item['activo']) aria-current="page" @endif
                            class="flex min-h-[2.75rem] items-center border-b-2 hover:text-sol {{ $item['activo'] ? 'border-sol text-sol' : 'border-transparent' }}">{{ $item['texto'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main id="contenido" tabindex="-1" class="marco pb-16 pt-6 focus:outline-none md:pt-8">
        @if ($volver)
            <a href="{{ $volver[1] }}" class="mb-2 inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">{{ $volver[0] }}</a>
        @endif
        <div class="mb-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-3 md:mb-8">
            <div class="min-w-0">
                <h1 class="titular break-words text-3xl md:text-4xl">{{ $titulo }}</h1>
                @if ($intro)
                    <p class="mt-2 max-w-2xl text-gris">{{ $intro }}</p>
                @endif
            </div>
            @isset($acciones)
                <div class="flex flex-wrap items-center gap-3">{{ $acciones }}</div>
            @endisset
        </div>

        @if (session('status'))
            <p role="status" class="mb-6 border-l-4 border-verde bg-pliego p-4 font-semibold">{{ session('status') }}</p>
        @endif

        @if ($errores->isNotEmpty())
            <div role="alert" class="mb-6 border-l-4 border-rojo bg-pliego p-4">
                <p class="font-bold">{{ $falla }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errores as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Lo muestra pulso.js en las páginas con editor --}}
        <p data-sesion="{{ route('pulso', absolute: false) }}" role="alert" hidden class="sticky top-[var(--menu-fijo)] z-30 mb-6 border-l-4 border-rojo bg-sol p-4 font-semibold">
            Tu sesión se cerró, pero tu texto sigue aquí. No cierres esta página:
            <a href="{{ route('login') }}" target="_blank" rel="noopener" class="underline underline-offset-4">entra de nuevo en otra pestaña</a> y vuelve para guardar.
        </p>

        {{ $slot }}

        @unless ($usuario->esAdmin())
            <p class="menor mt-12 border-t border-filete pt-4">
                ¿Dudas? Escríbenos a <a href="https://www.instagram.com/elpionerodevalparaiso/" class="underline underline-offset-4" target="_blank" rel="noopener">Instagram</a> o responde el correo de invitación.
            </p>
        @endunless
    </main>

    @stack('final')
</body>

</html>
