@php
    use App\Support\Datos;
    use App\Support\Grafico;

    $censos = Datos::indicador('poblacion-historica');
    [$anoCenso, $habitantes] = Datos::ultimo($censos, 1);
    [$anoCensoAntes, $habitantesAntes] = Datos::anterior($censos, 1);
    [$anoPrimero, $habitantesPrimero] = $censos['series'][0]['puntos'][0];
    $edades = Datos::indicador('poblacion-edades');
    $variacion = Datos::indicador('poblacion-variacion');

    $pobreza = Datos::indicador('pobreza-casen');
    $pobrezaComuna = Datos::valor($pobreza, 'Pobreza por ingresos', 0);

    $trabajadores = Datos::indicador('trabajadores-total');
    [$anoTrabajo, $empleo] = Datos::ultimo($trabajadores);
    [$anoTrabajoInicio, $empleoInicio] = $trabajadores['series'][0]['puntos'][0];
    $rubros = Datos::indicador('trabajadores-rubro')['series'][0]['puntos'];

    $puerto = Datos::indicador('puerto-toneladas');
    [$anoPuerto, $toneladas] = Datos::ultimo($puerto);
    [$anoPuertoAntes, $toneladasAntes] = Datos::anterior($puerto);
    $record = collect($puerto['series'][0]['puntos'])->sortByDesc(1)->first();

    $ingresos = Datos::indicador('municipio-ingresos');
    $propios = Datos::valor($ingresos, 'Ingresos propios permanentes', count($ingresos['series']) - 1);
    $participacion = Datos::indicador('participacion-2025');
    $votoComuna = Datos::valor($participacion, 'Comuna de Valparaíso');
    $votoRegion = Datos::valor($participacion, 'Región de Valparaíso');

    $pct = fn ($v) => Grafico::numero($v, 1) . ' %';
    $var = fn ($a, $b) => Grafico::conSigno(Grafico::variacion($a, $b)) . ' %';
@endphp

<x-sitio titulo="Data Valparaíso" descripcion="La ciudad en cifras: población, pobreza, trabajo, puerto y municipio, con datos públicos y su fuente." noIndexar>
    <x-portadilla titulo="Data Valparaíso" rotulo="La ciudad en cifras">
        Para levantar Valparaíso hay que conocerlo. Aquí juntamos los datos públicos de la comuna (censos, encuestas,
        empresas, puerto y municipio) comparados con la región y el país, cada uno con su fuente.
    </x-portadilla>

    {{-- Las cuatro cifras de portada --}}
    <div class="marco mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
        <x-datos.cifra rotulo="Habitantes" :valor="Grafico::numero($habitantes)"
            :contexto="'Censo ' . $anoCenso . ': ' . $var($habitantesAntes, $habitantes) . ' que en ' . $anoCensoAntes . '.'" enlace="#poblacion" />
        <x-datos.cifra rotulo="Pobreza por ingresos" :valor="Grafico::numero($pobrezaComuna, 1)" unidad="%"
            :contexto="'CASEN 2024. Región: ' . $pct(Datos::valor($pobreza, 'Pobreza por ingresos', 1)) . '; país: ' . $pct(Datos::valor($pobreza, 'Pobreza por ingresos', 2)) . '.'" enlace="#pobreza" />
        <x-datos.cifra rotulo="Trabajadores dependientes" :valor="Grafico::numero($empleo)"
            :contexto="'Empresas de la comuna, ' . $anoTrabajo . ': ' . $var($empleoInicio, $empleo) . ' que en ' . $anoTrabajoInicio . '.'" enlace="#trabajo" />
        <x-datos.cifra rotulo="Carga del puerto" :valor="Grafico::numero($toneladas / 1_000_000, 1)" unidad="mill. de t"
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
                    <h2 id="titulo-{{ $seccion['clave'] }}" class="titular text-4xl">{{ $seccion['titulo'] }}</h2>
                    <div class="mt-4 space-y-3 text-lg leading-snug">
                        @switch($seccion['clave'])
                            @case('poblacion')
                                <p>El Censo {{ $anoCenso }} contó <strong>{{ Grafico::numero($habitantes) }}</strong> habitantes en la comuna:
                                    <strong>{{ Grafico::conSigno(Datos::valor($variacion, 'Comuna de Valparaíso')) }} %</strong> que en {{ $anoCensoAntes }},
                                    mientras la región creció {{ $pct(Datos::valor($variacion, 'Región de Valparaíso')) }}.</p>
                                <p>En {{ $anoPrimero }} la ciudad tenía {{ Grafico::numero($habitantesPrimero) }} habitantes; creció casi sin pausa
                                    hasta 1960 y desde entonces se ha movido entre 250 y 300 mil.</p>
                                <p>Y envejece: hoy viven más personas de 65 años o más ({{ Grafico::numero(Datos::valor($edades, '65 años o más', 1)) }})
                                    que menores de 15 ({{ Grafico::numero(Datos::valor($edades, '0 a 14 años', 1)) }}). En 2017 era al revés.</p>
                                @break
                            @case('pobreza')
                                <p>Uno de cada cinco porteños vive en pobreza por ingresos (<strong>{{ $pct($pobrezaComuna) }}</strong>), más que en la región
                                    y en el país. La pobreza multidimensional, que mira además vivienda, salud, educación y trabajo, llega al
                                    {{ $pct(Datos::valor($pobreza, 'Pobreza multidimensional', 0)) }}.</p>
                                @break
                            @case('trabajo')
                                <p>Las empresas con domicilio en Valparaíso informaron <strong>{{ Grafico::numero($empleo) }}</strong> trabajadores en {{ $anoTrabajo }},
                                    {{ $var($empleoInicio, $empleo) }} que en {{ $anoTrabajoInicio }}.</p>
                                <p>{{ $rubros[0][0] }}, donde entra el puerto, es el rubro que más emplea; le siguen {{ Str::lower($rubros[1][0]) }} y {{ Str::lower($rubros[2][0]) }}.</p>
                                @break
                            @case('puerto')
                                <p>En {{ $anoPuerto }} los terminales movilizaron <strong>{{ Grafico::numero($toneladas) }}</strong> toneladas,
                                    {{ $var($toneladasAntes, $toneladas) }} que en {{ $anoPuertoAntes }}, pero todavía
                                    {{ Grafico::numero(abs(Grafico::variacion($record[1], $toneladas)), 1) }} % bajo el récord de {{ $record[0] }}.</p>
                                @break
                            @case('municipio')
                                <p>De cada 100 pesos que recibió la Municipalidad en {{ last($ingresos['series'])['nombre'] }}, unos
                                    {{ Grafico::numero(round($propios)) }} fueron ingresos propios permanentes (contribuciones, patentes, permisos de circulación); el resto
                                    llega sobre todo del Fondo Común Municipal y de transferencias.</p>
                                <p>En la elección de 2025 votó el <strong>{{ $pct($votoComuna) }}</strong> del padrón comunal,
                                    {{ Grafico::numero($votoRegion - $votoComuna, 1) }} puntos menos que en la región.</p>
                                @break
                        @endswitch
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
                Cesantía del Gran Valparaíso, la serie completa del puerto y los cruceros, la población desde el siglo XIX,
                educación, salud, seguridad y el presupuesto municipal año por año.
            </p>
            <p class="menor mt-4 max-w-2xl">
                Datos públicos, con su fuente. Si ves un error o conoces una base que debería estar aquí,
                <a href="{{ route('nosotros') }}#contacto" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">escríbenos</a>.
            </p>
        </section>
    </div>
</x-sitio>
