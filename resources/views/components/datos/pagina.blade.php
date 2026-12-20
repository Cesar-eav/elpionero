{{--
    Vista propia de una sección de Data Valparaíso (/data-valparaiso/{clave}): portadilla, índice fijo bajo el menú,
    el contenido de la sección (slot), columnas del tema, método y todas las fuentes de sus indicadores.
    `indice`: [ancla => título] de los bloques del slot. Slot `metodo`: cómo se calcularon las cifras derivadas.
--}}
@props(['seccion', 'bajada', 'indice' => [], 'columnas' => collect(), 'descripcion' => null])

@php
    use App\Support\Datos;

    $enlace = route('datos.show', $seccion['clave']);
    $indicadores = $seccion['todos'];
    $fuentes = $indicadores->flatMap(fn ($i) => $i['fuentes'])->unique('url')->sortBy('nombre')->values();
    $datos = [
        '@type' => 'CollectionPage',
        'name' => $seccion['titulo'] . ' · Data Valparaíso',
        'url' => $enlace,
        'about' => ['@type' => 'Place', 'name' => 'Valparaíso, Chile'],
        'isPartOf' => ['@type' => 'WebPage', 'name' => 'Data Valparaíso', 'url' => route('datos.index')],
        'hasPart' => $indicadores->map(fn ($i) => ['@type' => 'Dataset', 'name' => $i['titulo'] . ' (Valparaíso)', 'url' => Datos::enlace($i)])->all(),
    ];
@endphp

<x-sitio :titulo="$seccion['titulo'] . ' · Data Valparaíso'" :descripcion="$descripcion ?? $bajada" :datos="$datos">
    <div class="marco pt-8">
        <a href="{{ route('datos.index') }}" class="font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">← Data Valparaíso</a>
    </div>

    <x-portadilla :titulo="$seccion['titulo']" rotulo="Data Valparaíso">{{ $bajada }}</x-portadilla>

    @if ($indice)
        {{-- Fijo solo en pantallas grandes: en el celular dejaría muy poco lugar a la página --}}
        <nav aria-label="Partes de {{ $seccion['titulo'] }}" class="z-30 mt-10 border-y border-tinta bg-papel lg:sticky lg:top-[var(--menu-fijo)]">
            <ul class="marco flex gap-x-6 overflow-x-auto whitespace-nowrap font-rotulo text-sm font-bold">
                @foreach ($indice as $ancla => $titulo)
                    <li><a href="#{{ $ancla }}" class="block py-3 hover:text-rojo-texto">{{ $titulo }}</a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    <div class="marco">
        {{ $slot }}

        @if ($columnas->isNotEmpty())
            <section class="border-t-2 border-tinta py-12" aria-labelledby="columnas-seccion">
                <h2 id="columnas-seccion" class="titular text-3xl">Columnas sobre esto</h2>
                <div class="mt-6 grid gap-8 md:grid-cols-3">
                    @foreach ($columnas as $columna)
                        <x-tarjeta-columna :columna="$columna" nivel="h3" />
                    @endforeach
                </div>
            </section>
        @endif

        <section id="metodo" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-metodo">
            <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <h2 id="titulo-metodo" class="titular text-3xl">Cómo lo hicimos</h2>
                    <p class="mt-3 text-lg leading-snug text-gris">Datos públicos, con su fuente. Si ves un error, <a href="{{ route('nosotros') }}#contacto" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">escríbenos</a>.</p>
                </div>
                <div class="space-y-8 lg:col-span-8">
                    @isset($metodo)
                        <div class="space-y-3 text-lg leading-snug">{{ $metodo }}</div>
                    @endisset
                    <div>
                        <h3 class="antetitulo">Todos los datos de esta página</h3>
                        <ul class="mt-3 grid gap-x-8 sm:grid-cols-2">
                            @foreach ($indicadores as $indicador)
                                <li class="flex items-baseline justify-between gap-3 border-b border-filete py-2">
                                    <a href="{{ Datos::enlace($indicador) }}" class="font-lectura text-lg leading-snug hover:text-rojo-texto">{{ $indicador['titulo'] }}</a>
                                    <a href="{{ route('datos.csv', $indicador['clave']) }}" class="menor shrink-0 font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4" aria-label="CSV: {{ $indicador['titulo'] }}">CSV</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <h3 class="antetitulo">Fuentes</h3>
                        <ul class="menor mt-3 space-y-1">
                            @foreach ($fuentes as $fuente)
                                <li><a href="{{ $fuente['url'] }}" target="_blank" rel="noopener" class="underline decoration-filete underline-offset-2 hover:decoration-rojo">{{ $fuente['nombre'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-4"><x-suscripcion /></div>

</x-sitio>
