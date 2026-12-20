@props(['grande' => false])

@php
    $menu = [
        ['Columnas', url('columnas'), 'columnas', 'articulo/*', 'cable-a-tierra*', 'columnista/*', 'firmas'],
        ['Temas', url('temas'), 'temas', 'tema/*'],
        ['La revista', url('revistas-lista'), 'revistas-lista', 'revista/*', 'editorial*'],
        ['Entrevistas', url('entrevistas'), 'entrevistas', 'entrevista/*'],
        ['Nosotros', url('nosotros'), 'nosotros'],
    ];
    $mas = [
        ['Cable a Tierra', url('cable-a-tierra')],
        ['Editoriales', url('editoriales')],
        ['Quiénes escriben', url('firmas')],
        ['Data Valparaíso', url('data-valparaiso')],
        ['Denuncias', url('denuncias')],
        ['Notas', url('noticias')],
    ];
    $hoy = now()->timezone('America/Santiago');
@endphp

{{--
    El menú queda fijo al bajar: en teléfonos y tabletas, la banda negra; en pantallas grandes, solo la barra de
    secciones. El `contents` es para que se fijen respecto de toda la página y no solo dentro del <header>.
    Lo que se despliega va encima del texto (absolute), para no moverlo.
--}}
<header class="contents">
    <div class="sticky top-0 z-40 lg:static">
        {{-- Banda negra de la portada impresa: fecha, nombre y barco --}}
        <div class="bg-tinta text-papel">
            <div class="marco flex items-center gap-3 {{ $grande ? 'py-4 lg:py-7' : 'py-2.5' }}">
                @if ($grande)
                    <p class="hidden w-44 shrink-0 font-rotulo font-extrabold uppercase leading-tight lg:block">
                        <span class="block text-lg tracking-wide text-rojo">{{ \App\Support\Texto::fecha($hoy, 'MMMM') }}</span>
                        <span class="block text-2xl tracking-[0.2em] text-sol">{{ $hoy->year }}</span>
                    </p>
                @endif

                <a href="{{ url('/') }}" class="flex min-w-0 flex-1 items-center gap-3 {{ $grande ? 'lg:justify-center lg:text-center' : '' }}">
                    <img src="{{ asset('img/barco.webp') }}" alt="" width="320" height="316"
                        class="h-12 w-12 shrink-0 {{ $grande ? 'sm:h-16 sm:w-16 lg:hidden' : '' }}">
                    <span class="min-w-0">
                        <{{ $grande ? 'h1' : 'span' }} class="block font-gotica leading-none {{ $grande ? 'text-[1.6rem] min-[400px]:text-[1.85rem] sm:text-5xl lg:text-[4.1rem] xl:text-[4.6rem]' : 'text-2xl sm:text-3xl' }}">El Pionero de Valparaíso</{{ $grande ? 'h1' : 'span' }}>
                        <span class="mt-1 font-rotulo font-semibold text-sol {{ $grande ? 'block text-xs sm:text-sm lg:mt-3 lg:text-base lg:tracking-wide' : 'hidden text-xs sm:block' }}">La revista del Puerto</span>
                    </span>
                </a>

                @if ($grande)
                    <img src="{{ asset('img/barco.webp') }}" alt="" width="320" height="316" class="hidden h-36 w-auto shrink-0 pl-8 lg:block">
                @endif

                <button type="button" data-alterna aria-controls="menu-movil" aria-expanded="false"
                    class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center lg:hidden">
                    <x-icono nombre="menu" class="h-7 w-7" />
                    <span class="sr-only">Menú</span>
                </button>
            </div>
        </div>
        <div class="h-1.5 bg-rojo"></div>

        {{-- Menú en teléfonos y tabletas --}}
        <nav id="menu-movil" hidden aria-label="Menú" class="absolute inset-x-0 top-full max-h-[calc(100dvh-100%)] overflow-y-auto overscroll-contain border-b-4 border-rojo bg-papel lg:!hidden">
            <div class="marco py-5">
                <form action="{{ route('buscar') }}" method="GET" role="search" class="flex">
                    <label for="buscar-movil" class="sr-only">Buscar en El Pionero</label>
                    <input id="buscar-movil" type="search" name="q" required value="{{ request('q') }}" placeholder="Buscar" class="campo border-r-0">
                    <button type="submit" class="flex w-12 shrink-0 items-center justify-center bg-tinta text-papel">
                        <x-icono nombre="buscar" /><span class="sr-only">Buscar</span>
                    </button>
                </form>

                <ul class="mt-4 divide-y divide-filete border-b border-filete font-lectura text-2xl font-semibold">
                    @foreach ($menu as $item)
                        <li><a href="{{ $item[1] }}" class="block py-3">{{ $item[0] }}</a></li>
                    @endforeach
                </ul>

                <ul class="mt-4 grid grid-cols-2 gap-x-4 font-rotulo text-[0.9375rem] font-semibold">
                    @foreach ($mas as [$texto, $enlace])
                        <li><a href="{{ $enlace }}" class="block py-2.5">{{ $texto }}</a></li>
                    @endforeach
                    <li><a href="{{ \App\Support\Pindoor::url() }}" target="_blank" rel="noopener" class="block py-2.5">Pindoor</a></li>
                </ul>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <x-quiero-escribir clase="boton-linea" :con-icono="false" />
                    <a href="{{ route('aportes') }}" class="boton-verde"><x-icono nombre="corazon" class="h-4 w-4" /> Apóyanos</a>
                </div>
            </div>
        </nav>
    </div>

    {{-- Menú en pantallas grandes --}}
    <div class="hidden lg:sticky lg:top-0 lg:z-40 lg:block">
        <nav aria-label="Principal" class="border-b border-tinta bg-papel">
            <div class="marco flex items-stretch justify-between">
                <ul class="-ml-3 flex items-stretch font-rotulo text-[0.9375rem] font-bold">
                    @foreach ($menu as $item)
                        @php $activo = request()->is(...array_slice($item, 2)); @endphp
                        <li>
                            <a href="{{ $item[1] }}" @if ($activo) aria-current="true" @endif
                                class="flex h-full min-h-[3.25rem] items-center border-b-4 px-3 hover:border-rojo {{ $activo ? 'border-rojo' : 'border-transparent' }}">{{ $item[0] }}</a>
                        </li>
                    @endforeach
                    <li class="relative">
                        <button type="button" data-alterna aria-controls="menu-mas" aria-expanded="false"
                            class="flex h-full min-h-[3.25rem] items-center gap-1 border-b-4 border-transparent px-3 hover:border-rojo">
                            Más <x-icono nombre="abajo" class="h-4 w-4" />
                        </button>
                        <div id="menu-mas" hidden class="absolute left-0 top-full z-40 w-60 border border-tinta border-t-4 border-t-rojo bg-papel py-2">
                            @foreach ($mas as [$texto, $enlace])
                                <a href="{{ $enlace }}" class="block px-4 py-2.5 hover:bg-pliego">{{ $texto }}</a>
                            @endforeach
                            <a href="{{ \App\Support\Pindoor::url() }}" target="_blank" rel="noopener" class="mt-2 block border-t border-filete px-4 pb-2 pt-3 hover:bg-pliego">
                                Pindoor
                                <span class="block text-xs font-medium text-gris">Guía turística de Valparaíso</span>
                            </a>
                        </div>
                    </li>
                </ul>

                <div class="flex items-center gap-2">
                    <button type="button" data-alterna aria-controls="buscador" aria-expanded="false"
                        class="flex h-11 w-11 items-center justify-center hover:text-rojo-texto">
                        <x-icono nombre="buscar" />
                        <span class="sr-only">Buscar</span>
                    </button>
                    <x-quiero-escribir clase="inline-flex min-h-[2.5rem] items-center px-3 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto" :con-icono="false" />
                    <a href="{{ route('aportes') }}" class="inline-flex min-h-[2.5rem] items-center gap-2 bg-verde px-4 font-rotulo text-sm font-bold text-white transition-colors hover:bg-tinta">
                        <x-icono nombre="corazon" class="h-4 w-4" /> Apóyanos
                    </a>
                </div>
            </div>
        </nav>

        <div id="buscador" hidden class="absolute inset-x-0 top-full border-b border-tinta bg-pliego">
            <form action="{{ route('buscar') }}" method="GET" role="search" class="marco flex gap-2 py-5">
                <label for="buscar-escritorio" class="sr-only">Buscar en El Pionero</label>
                <input id="buscar-escritorio" type="search" name="q" required value="{{ request('q') }}" placeholder="Un tema, una persona, un barrio…" class="campo">
                <button type="submit" class="boton-tinta shrink-0">Buscar</button>
            </form>
        </div>
    </div>
</header>
