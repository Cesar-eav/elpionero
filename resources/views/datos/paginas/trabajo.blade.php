@php
    use App\Support\Datos;
    use App\Support\Empleo;
    use App\Support\Grafico;

    $d = fn (string $clave) => Datos::indicador($clave);

    // Desocupación: último trimestre móvil contra el mismo un año antes (12 puntos atrás)
    $men = $d('desocupacion-mensual');
    $hace = fn ($s) => [last($s['puntos']), $s['puntos'][count($s['puntos']) - 13] ?? null];
    [[$periodo, $gran], $granAntes] = $hace($men['series'][2]);
    [[, $region], $regionAntes] = $hace($men['series'][1]);
    [[, $pais], $paisAntes] = $hace($men['series'][0]);
    $picoGran = collect($men['series'][2]['puntos'])->sortByDesc(1)->first();
    $inf = $d('informalidad');
    [[, $informal], $informalAntes] = $hace($inf['series'][0]);
    $anual = $d('desocupacion');
    [$anoAnual, $granAnual] = Datos::ultimo($anual, 2);

    // Empresas y trabajadores (SII)
    [$anoTrab, $trabajadores] = Datos::ultimo($d('trabajadores-total'));
    $mejorTrab = collect($d('trabajadores-total')['series'][0]['puntos'])->sortByDesc(1)->first();
    [$anoEmp, $empresas] = Datos::ultimo($d('empresas-total'));
    [$anoEmp0, $empresas0] = $d('empresas-total')['series'][0]['puntos'][0];

    // Explorador: lo que se ve sin JavaScript (trabajadores por rubro del último año) lo calcula el servidor igual que el navegador
    $explorador = Empleo::explorador();
    $ano = max($explorador['anos']);
    $reparto = function (string $territorio, string $contar = 'trabajadores', string $por = 'rubro') use ($explorador, $ano) {
        $v = $explorador['vistas'][$por][$contar];
        $valores = $v['valores'][$territorio][$ano];
        $total = array_sum($valores);

        return collect($v['categorias'])->map(fn ($nombre, $i) => ['nombre' => $nombre, 'valor' => $valores[$i], 'proporcion' => $total ? $valores[$i] / $total : 0])
            ->sortByDesc('valor')->values();
    };
    $comuna = $reparto('comuna');
    $enPais = $reparto('pais')->pluck('proporcion', 'nombre');
    $pesa = $comuna->filter(fn ($c) => ! str_starts_with($c['nombre'], 'Sin ') && $c['proporcion'] >= 0.02 && $enPais[$c['nombre']] > 0)
        ->map(fn ($c) => $c + ['pais' => $enPais[$c['nombre']], 'veces' => $c['proporcion'] / $enPais[$c['nombre']]])
        ->sortByDesc('veces')->first();
    $grandes = $reparto('comuna', 'trabajadores', 'tamano')->firstWhere('nombre', 'Grande');
    $grandesPais = $reparto('pais', 'trabajadores', 'tamano')->firstWhere('nombre', 'Grande');
    $micro = $reparto('comuna', 'empresas', 'tamano')->firstWhere('nombre', 'Micro');
    $microTrab = $reparto('comuna', 'trabajadores', 'tamano')->firstWhere('nombre', 'Micro');

    $colores = ['comuna' => Grafico::DESTACADO, 'region' => Grafico::CONTEXTO[0], 'pais' => Grafico::CONTEXTO[1]];
    $porcentaje = fn ($p) => Grafico::numero($p * 100, 1) . ' %';
    $cambio = fn ($desde, $hasta) => $hasta > $desde ? 'subió a' : ($hasta < $desde ? 'bajó a' : 'se mantuvo en');

    // Botones de los controles (los mismos de Municipio): radios y un interruptor con perilla
    $opcion = 'flex min-h-[2.5rem] cursor-pointer items-center border-2 border-tinta px-3 font-rotulo text-sm font-bold hover:bg-pliego peer-checked:bg-tinta peer-checked:text-papel peer-focus-visible:ring-2 peer-focus-visible:ring-sol peer-focus-visible:ring-offset-2';
    $interruptor = $opcion . ' gap-2 whitespace-nowrap peer-checked:[&_.perilla]:translate-x-3';
    $perilla = '<span class="relative h-4 w-7 shrink-0 border-2 border-current" aria-hidden="true"><span class="perilla absolute left-0.5 top-0.5 h-2 w-2 bg-current transition-transform motion-reduce:transition-none"></span></span>';
@endphp

{{-- Antes del componente: el layout pinta el stack al cerrarse --}}
@push('final')
    @vite('resources/js/datos.js')
@endpush

<x-datos.pagina :seccion="$seccion" :columnas="$columnas"
    bajada="Cuánta gente busca trabajo y no lo encuentra, cuánto trabajo es informal y en qué rubros están las empresas de Valparaíso y sus trabajadores, comparados con la región y el país."
    :indice="['desocupacion' => 'Desocupación', 'explorador' => 'Explora', 'tamano' => 'Tamaño', 'en-el-tiempo' => 'En el tiempo', 'glosario' => 'Glosario', 'metodo' => 'Cómo lo hicimos']">

    {{-- Lo principal, en palabras y en cuatro cifras --}}
    <section class="py-12" aria-label="Resumen">
        <div class="max-w-3xl space-y-3 text-xl leading-snug">
            <p>En {{ $periodo }} la desocupación del Gran Valparaíso {{ $cambio($granAntes[1], $gran) }} <strong>{{ Grafico::numero($gran, 1) }} %</strong>,
                desde {{ Grafico::numero($granAntes[1], 1) }} % un año antes.
                @if ($picoGran[1] > $gran) Llegó a {{ Grafico::numero($picoGran[1], 1) }} % en {{ $picoGran[0] }}.@endif
                @if ($gran > $granAntes[1] && $region > $regionAntes[1] && $pais > $paisAntes[1]) En la región y en el país también subió.@endif</p>
            <p>Las empresas con domicilio en la comuna informaron {{ Grafico::numero($trabajadores) }} trabajadores en {{ $anoTrab }}{{ $mejorTrab[0] !== $anoTrab ? ', menos que en ' . $mejorTrab[0] : '' }}.
                @if ($pesa) En {{ Str::lower($pesa['nombre']) }}{{ str_starts_with($pesa['nombre'], 'Transporte') ? ', donde entra el puerto,' : '' }} trabaja el {{ $porcentaje($pesa['proporcion']) }} de ellos:
                    {{ Grafico::numero($pesa['veces'], 1) }} veces la proporción del país.@endif</p>
        </div>
        <div class="mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
            <x-datos.cifra :rotulo="'Desocupación, ' . $periodo" :valor="Grafico::numero($gran, 1)" unidad="%"
                :contexto="'Gran Valparaíso. Un año antes, ' . Grafico::numero($granAntes[1], 1) . ' %.'" />
            <x-datos.cifra :rotulo="'Informalidad, ' . $periodo" :valor="Grafico::numero($informal, 1)" unidad="%"
                :contexto="'De las personas ocupadas en la región. Un año antes, ' . Grafico::numero($informalAntes[1], 1) . ' %.'" />
            <x-datos.cifra :rotulo="'Trabajadores ' . $anoTrab" :valor="Grafico::numero($trabajadores)"
                contexto="Dependientes, informados por las empresas con domicilio en la comuna (SII)." />
            <x-datos.cifra :rotulo="'Empresas ' . $anoEmp" :valor="Grafico::numero($empresas)"
                :contexto="'Con domicilio en la comuna. En ' . $anoEmp0 . ' eran ' . Grafico::numero($empresas0) . '.'" />
        </div>
    </section>

    <section id="desocupacion" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-desocupacion">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 id="titulo-desocupacion" class="titular text-4xl">Desocupación</h2>
                <div class="mt-4 space-y-3 text-lg leading-snug">
                    <p>De cada 100 personas que trabajan o buscan trabajo en el Gran Valparaíso, {{ Grafico::numero(round($gran)) }} no lo encuentran.
                        En la región son {{ Grafico::numero($region, 1) }} % y en el país, {{ Grafico::numero($pais, 1) }} % ({{ $periodo }}).</p>
                    <p>Un año antes eran {{ Grafico::numero($regionAntes[1], 1) }} % en la región y {{ Grafico::numero($paisAntes[1], 1) }} % en el país{{ $gran > $granAntes[1] && $pais > $paisAntes[1] ? ': la subida no es solo de Valparaíso' : '' }}.</p>
                    <p>La ocupación informal de la región {{ $cambio($informalAntes[1], $informal) }} {{ Grafico::numero($informal, 1) }} %.</p>
                    <p class="menor">El INE no mide la desocupación por comuna: el Gran Valparaíso (Valparaíso, Viña del Mar, Concón, Quilpué y Villa Alemana) es lo más cercano.
                        La serie larga, solo con octubre-diciembre, llega a {{ $anoAnual }} ({{ Grafico::numero($granAnual, 1) }} % en el Gran Valparaíso).</p>
                </div>
            </div>
            <div class="space-y-12 lg:col-span-8">
                <x-datos.grafico :indicador="$men" />
                <x-datos.grafico :indicador="$inf" />
            </div>
        </div>
    </section>

    {{--
        Explorador: sin JavaScript se ven las tres cifras de los trabajadores por rubro del último año (y los gráficos de
        más abajo). Con él, se elige año, qué contar y cómo agrupar, y se compara con la región y el país.
    --}}
    <section id="explorador" class="scroll-mt-16 border-t-2 border-tinta pb-4 pt-12" aria-labelledby="titulo-explorador"
        data-empleo data-colores='@json($colores)'>
        <script type="application/json" data-datos>@json($explorador)</script>

        <h2 id="titulo-explorador" class="titular text-4xl">Explora empresas y trabajadores</h2>
        <p class="mt-3 max-w-2xl text-lg leading-snug" data-con-js hidden>Elige un año, qué contar y cómo agruparlo. Con «Comparar» se ve,
            rubro por rubro, si Valparaíso se parece a la región y al país.</p>
        <p class="menor mt-2 max-w-2xl">Cifras del SII. Los porcentajes son cálculo de El Pionero: ver
            <a href="#metodo" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">cómo lo hicimos</a>.</p>

        {{-- Fijos solo en pantallas grandes: en el celular son cuatro filas y taparían la lista --}}
        <form class="z-20 mt-6 border-y-2 border-tinta bg-papel py-2 lg:sticky lg:top-[calc(var(--menu-fijo)+2.875rem)]"
            data-controles hidden aria-label="Qué mostrar">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <fieldset class="flex gap-1">
                    <legend class="sr-only">Año</legend>
                    @foreach ($explorador['anos'] as $a)
                        <label class="relative shrink-0"><input type="radio" name="ano" value="{{ $a }}" class="peer sr-only" @checked($a === $ano)><span class="{{ $opcion }} tabular-nums">{{ $a }}</span></label>
                    @endforeach
                </fieldset>
                <fieldset class="flex gap-1">
                    <legend class="sr-only">Qué contar</legend>
                    @foreach (['trabajadores' => 'Trabajadores', 'empresas' => 'Empresas'] as $valor => $nombre)
                        <label class="relative"><input type="radio" name="contar" value="{{ $valor }}" class="peer sr-only" @checked($loop->first)><span class="{{ $opcion }}">{{ $nombre }}</span></label>
                    @endforeach
                </fieldset>
                <fieldset class="flex gap-1">
                    <legend class="sr-only">Cómo agrupar</legend>
                    @foreach (['rubro' => 'Por rubro', 'tamano' => 'Por tamaño'] as $valor => $nombre)
                        <label class="relative"><input type="radio" name="por" value="{{ $valor }}" class="peer sr-only" @checked($loop->first)><span class="{{ $opcion }}">{{ $nombre }}</span></label>
                    @endforeach
                </fieldset>
                <label class="relative"><input type="checkbox" role="switch" name="comparar" value="si" class="peer sr-only"><span class="{{ $interruptor }}">{!! $perilla !!}Comparar con región y país</span></label>
            </div>
        </form>

        <p class="sr-only" aria-live="polite" data-anuncio></p>

        <p class="mt-8 font-rotulo text-sm font-bold" data-viendo>Trabajadores de {{ $ano }}, por rubro.</p>
        <div class="mt-4 grid gap-x-8 gap-y-8 sm:grid-cols-3">
            <x-datos.cifra :rotulo="'Trabajadores ' . $ano" :valor="Grafico::numero($comuna->sum('valor'))"
                contexto="Dependientes, informados por empresas con domicilio en la comuna." data-cifra="total" />
            <x-datos.cifra rotulo="El rubro con más trabajadores" :valor="Grafico::numero($comuna[0]['proporcion'] * 100, 1)" unidad="%"
                :contexto="$comuna[0]['nombre'] . ': ' . Grafico::numero($comuna[0]['valor']) . ' de ' . Grafico::numero($comuna->sum('valor')) . '.'" data-cifra="mayor" />
            <x-datos.cifra rotulo="Pesa más que en el país" :valor="$pesa ? Grafico::numero($pesa['veces'], 1) : '—'" :unidad="$pesa ? 'veces' : ''"
                :contexto="$pesa ? $pesa['nombre'] . ': ' . $porcentaje($pesa['proporcion']) . ' en la comuna, ' . $porcentaje($pesa['pais']) . ' en el país.' : 'Ninguno pesa más que en el país.'" data-cifra="pesa" />
        </div>

        <div class="mt-12 max-w-3xl" data-interactivo hidden>
            <h3 class="font-lectura text-2xl font-semibold leading-tight" data-titulo-lista>Trabajadores por rubro en {{ $ano }}</h3>
            <p class="menor mt-1" data-explica-lista></p>
            <div class="mt-3" data-leyenda hidden>
                <x-datos.leyenda :colores="array_values($colores)" :series="collect(Empleo::TERRITORIOS)->map(fn ($n) => ['nombre' => $n])->values()->all()" />
            </div>
            <ul class="mt-4 divide-y divide-filete border-y border-filete" data-lista></ul>
            <button type="button" class="mt-4 py-1 font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto" data-ver-todo hidden></button>
        </div>

        <p class="menor mt-12 border-t border-filete pt-3" data-con-js hidden>Un salto brusco en un rubro de un año a otro puede ser una sola empresa
            grande que cambió de domicilio o de rubro.</p>
    </section>

    <section id="tamano" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-tamano">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 id="titulo-tamano" class="titular text-4xl">Tamaño</h2>
                <p class="mt-4 text-lg leading-snug">Las empresas grandes de la comuna emplean al <strong>{{ $porcentaje($grandes['proporcion']) }}</strong> de sus trabajadores;
                    en el país, al {{ $porcentaje($grandesPais['proporcion']) }}. Las micro son el {{ $porcentaje($micro['proporcion']) }} de las empresas,
                    pero emplean al {{ $porcentaje($microTrab['proporcion']) }} de los trabajadores dependientes.</p>
            </div>
            <div class="space-y-12 lg:col-span-8">
                <x-datos.grafico :indicador="$d('tamano-trabajadores')" />
                <x-datos.grafico :indicador="$d('tamano-empresas')" />
            </div>
        </div>
    </section>

    <section id="en-el-tiempo" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-tiempo">
        <h2 id="titulo-tiempo" class="titular text-4xl">En el tiempo</h2>
        <p class="mt-3 max-w-2xl text-lg leading-snug text-gris">Las series completas. Cada gráfico trae su tabla y su CSV.</p>
        <div class="mt-8 grid gap-x-12 gap-y-12 lg:grid-cols-2">
            @foreach (['desocupacion', 'trabajadores-total', 'empresas-total', 'trabajadores-rubro', 'rubros-trabajadores', 'rubros-empresas'] as $clave)
                <x-datos.grafico :indicador="$d($clave)" />
            @endforeach
        </div>
    </section>

    <section id="glosario" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-glosario">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <h2 id="titulo-glosario" class="titular text-4xl lg:col-span-4">Glosario</h2>
            <dl class="grid gap-x-10 gap-y-6 text-lg leading-snug sm:grid-cols-2 lg:col-span-8">
                <div>
                    <dt class="font-rotulo font-bold">Tasa de desocupación</dt>
                    <dd class="mt-1">De las personas de 15 años o más que trabajan o buscan trabajo (la fuerza de trabajo), qué porcentaje no tiene empleo,
                        lo buscó en las últimas cuatro semanas y está disponible para empezar.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Trimestre móvil</dt>
                    <dd class="mt-1">La Encuesta Nacional de Empleo informa cada mes el promedio de los últimos tres meses. Como el empleo cambia con la temporada,
                        lo justo es comparar un trimestre con el mismo del año anterior.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Ocupación informal</dt>
                    <dd class="mt-1">Asalariados sin cotización de pensión y salud por su trabajo, y quienes trabajan por cuenta propia o emplean a otros
                        en un negocio no registrado en el SII.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Gran Valparaíso</dt>
                    <dd class="mt-1">La conurbación de Valparaíso, Viña del Mar, Concón, Quilpué y Villa Alemana. Es lo más cerca de la comuna que mide la encuesta.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Trabajadores dependientes (SII)</dt>
                    <dd class="mt-1">Los que las empresas informan al SII en sus declaraciones de remuneraciones. Se cuentan donde la empresa tiene su domicilio,
                        no donde vive o trabaja la persona.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Tamaño de una empresa</dt>
                    <dd class="mt-1">El SII la clasifica por sus ventas anuales: micro, hasta 2.400 UF; pequeña, hasta 25.000; mediana, hasta 100.000; grande, más.</dd>
                </div>
            </dl>
        </div>
    </section>

    <x-slot:metodo>
        <p><strong>Desocupación e informalidad:</strong> Encuesta Nacional de Empleo del INE. Región y país, del Banco Central; el Gran Valparaíso y la
            informalidad, de los boletines regionales del INE de cada trimestre. Es una encuesta: cada cifra tiene un margen de error, y una diferencia de
            pocas décimas puede no ser un cambio real.</p>
        <p><strong>Empresas y trabajadores:</strong> Estadísticas de Empresas del SII, tal como las publica la BCN en su reporte comunal. Cuentan las empresas
            con domicilio tributario en la comuna y los trabajadores que ellas informan, aunque trabajen en otra parte; una cadena con casa matriz en
            Santiago no suma sus trabajadores de Valparaíso aquí. Para cada año se usa el reporte más reciente, porque el SII corrige sus cifras.</p>
        <p><strong>Porcentajes y «pesa más»</strong> (cálculo de El Pionero): la parte de cada rubro o tamaño en el total de su territorio y año. «Pesa más que
            en el país» divide esa parte en la comuna por la del país, entre los rubros o tamaños que son al menos el 2 % de la comuna (sin contar «sin información»).</p>
        <p><strong>Lo que falta:</strong> la desocupación de la comuna (el INE no la mide), los sueldos y en qué comuna trabajan los porteños. Si tienes datos públicos de alguno, escríbenos.</p>
    </x-slot:metodo>

</x-datos.pagina>
