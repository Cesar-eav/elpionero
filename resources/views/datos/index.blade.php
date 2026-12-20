@php
    use App\Support\Datos;
    use App\Support\Grafico;

    // Para los textos de cada sección (datos/secciones/*)
    $d = fn (string $clave) => Datos::indicador($clave);
    $D = Datos::class;
    $G = Grafico::class;

    $censos = $d('poblacion-historica');
    [$anoCenso, $habitantes] = Datos::ultimo($censos, 1);
    [$anoCensoAntes, $habitantesAntes] = Datos::anterior($censos, 1);
    $pobreza = $d('pobreza-casen');
    $desocupacion = $d('desocupacion');
    [$anoDesocupacion, $tasaGran] = Datos::ultimo($desocupacion, 2);
    $puerto = $d('puerto-toneladas');
    [$anoPuerto, $toneladas] = Datos::ultimo($puerto);
    [$anoPuertoAntes, $toneladasAntes] = Datos::anterior($puerto);

    $pct = fn ($v) => Grafico::numero($v, 1) . ' %';
    $var = fn ($a, $b) => Grafico::conSigno(Grafico::variacion($a, $b)) . ' %';
@endphp

<x-sitio titulo="Data Valparaíso" descripcion="La ciudad en cifras: población desde 1865, pobreza, trabajo, puerto, educación, salud, seguridad y municipio, con datos públicos y su fuente."
    :datos="['@type' => 'CollectionPage', 'name' => 'Data Valparaíso', 'url' => route('datos.index'), 'about' => ['@type' => 'Place', 'name' => 'Valparaíso, Chile']]">
    <x-portadilla titulo="Data Valparaíso" rotulo="La ciudad en cifras">
        Para levantar Valparaíso hay que conocerlo. Aquí juntamos los datos públicos de la comuna (censos, encuestas,
        empresas, puerto, colegios, salud, seguridad y municipio) comparados con la región y el país, cada uno con su fuente.
    </x-portadilla>

    {{-- Las cuatro cifras de portada --}}
    <div class="marco mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
        <x-datos.cifra rotulo="Habitantes" :valor="Grafico::numero($habitantes)"
            :contexto="'Censo ' . $anoCenso . ': ' . $var($habitantesAntes, $habitantes) . ' que en ' . $anoCensoAntes . '.'" enlace="#poblacion" />
        <x-datos.cifra rotulo="Pobreza por ingresos" :valor="Grafico::numero(Datos::valor($pobreza, 'Pobreza por ingresos'), 1)" unidad="%"
            :contexto="'CASEN 2024. Región: ' . $pct(Datos::valor($pobreza, 'Pobreza por ingresos', 1)) . '; país: ' . $pct(Datos::valor($pobreza, 'Pobreza por ingresos', 2)) . '.'" enlace="#pobreza" />
        <x-datos.cifra rotulo="Desocupación" :valor="Grafico::numero($tasaGran, 1)" unidad="%"
            :contexto="'Gran Valparaíso, oct.-dic. ' . $anoDesocupacion . '. Región: ' . $pct(Datos::valor($desocupacion, (string) $anoDesocupacion, 1)) . '; país: ' . $pct(Datos::valor($desocupacion, (string) $anoDesocupacion, 0)) . '.'" enlace="#trabajo" />
        <x-datos.cifra rotulo="Carga del puerto" :valor="Grafico::numero($toneladas, 1)" unidad="mill. de t"
            :contexto="'Toneladas en ' . $anoPuerto . ': ' . $var($toneladasAntes, $toneladas) . ' que en ' . $anoPuertoAntes . '.'" enlace="#puerto" />
    </div>

    {{-- Índice: queda fijo bajo el menú al bajar --}}
    <nav aria-label="Secciones de Data Valparaíso" class="sticky top-[var(--menu-fijo)] z-30 mt-12 border-y border-tinta bg-papel">
        <ul class="marco flex gap-x-6 overflow-x-auto whitespace-nowrap font-rotulo text-sm font-bold">
            @foreach ($secciones as $seccion)
                <li><a href="#{{ $seccion['clave'] }}" class="block py-3 hover:text-rojo-texto">{{ $seccion['titulo'] }}</a></li>
            @endforeach
        </ul>
    </nav>

    <div class="marco">
        @foreach ($secciones as $seccion)
            <section id="{{ $seccion['clave'] }}" class="grid scroll-mt-16 gap-x-12 gap-y-8 border-t-2 border-tinta py-12 first:border-t-0 lg:grid-cols-12" aria-labelledby="titulo-{{ $seccion['clave'] }}">
                <div class="lg:col-span-4">
                    <div class="lg:sticky lg:top-[calc(var(--menu-fijo)+4rem)]">
                        <h2 id="titulo-{{ $seccion['clave'] }}" class="titular text-4xl">{{ $seccion['titulo'] }}</h2>
                        <div class="mt-4 space-y-3 text-lg leading-snug">
                            @include('datos.secciones.' . $seccion['clave'])
                        </div>
                        @if (Datos::tienePagina($seccion['clave']))
                            <a href="{{ Datos::enlaceSeccion($seccion['clave']) }}" class="boton-tinta mt-6">Explorar año por año →</a>
                        @endif

                        @if ($seccion['columnas']->isNotEmpty())
                            <div class="mt-8 border-t border-tinta pt-4">
                                <p class="antetitulo">Columnas sobre esto</p>
                                <div class="mt-4 space-y-6">
                                    @foreach ($seccion['columnas'] as $columna)
                                        <x-tarjeta-columna :columna="$columna" nivel="h3" />
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-12 lg:col-span-8">
                    @foreach ($seccion['indicadores'] as $indicador)
                        <x-datos.grafico :indicador="$indicador" />
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="border-t-2 border-tinta py-10" aria-labelledby="proximamente">
            <h2 id="proximamente" class="titular text-3xl">Lo que viene</h2>
            <p class="mt-3 max-w-2xl text-lg leading-snug text-gris">
                Los contenedores y los cruceros del puerto, la deuda municipal y una vista propia, como la de
                <a href="{{ Datos::enlaceSeccion('municipio') }}" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">Municipio y ciudadanía</a>, para cada sección.
            </p>
            <p class="menor mt-4 max-w-2xl">
                Datos públicos, con su fuente. Si ves un error o conoces una base que debería estar aquí,
                <a href="{{ route('nosotros') }}#contacto" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">escríbenos</a>.
            </p>
        </section>
    </div>
</x-sitio>
