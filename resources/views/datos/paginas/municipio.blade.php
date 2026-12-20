@php
    use App\Support\Datos;
    use App\Support\Grafico;
    use App\Support\Presupuesto;

    $d = fn (string $clave) => Datos::indicador($clave);
    $explorador = Presupuesto::municipio();
    $ano = max($explorador['anos']);
    $anoInicio = min($explorador['anos']);
    $ingreso = $explorador['ingresos']['total'][$ano] * 1000;
    $gasto = $explorador['gastos']['total'][$ano] * 1000;
    $propios = $explorador['ingresos']['partes'][0]['valores'][$ano] * 1000;
    $habitante = Datos::cifras($d('municipio-por-habitante'))[$ano];

    // Ingresos propios como % del total, la serie que publica SINIM desde 2015
    $proporcion = Datos::cifras($d('municipio-ingresos'));
    $anoProporcion = min(array_keys($proporcion));

    // Comparación: una fila por comuna, de los tres JSON de comparación
    $porcentajes = $d('municipio-comparacion');
    $montos = $d('municipio-comparacion-montos');
    $porHabitante = $d('municipio-comparacion-habitante');
    $comunas = collect($porcentajes['original'][0]['puntos'])->pluck(0)->map(fn ($comuna) => [
        'comuna' => $comuna,
        'ingreso' => Datos::cifras($montos, 0)[$comuna],
        'gasto' => Datos::cifras($montos, 1)[$comuna],
        'habitante' => Datos::cifras($porHabitante)[$comuna],
        'propios' => Datos::cifras($porcentajes, 0)[$comuna],
        'fcm' => Datos::cifras($porcentajes, 1)[$comuna],
        'transferencias' => Datos::cifras($porcentajes, 2)[$comuna],
    ]);
    $valpo = $comunas->first();
    $vecina = $comunas->firstWhere('comuna', 'Viña del Mar');
    $masPropios = $comunas->sortByDesc('propios')->first();
    $masFcm = $comunas->sortByDesc('fcm')->first()['comuna'] === $valpo['comuna'];

    $colores = ['propios' => Grafico::DESTACADO, 'fcm' => Grafico::CONTEXTO[0], 'transferencias' => Grafico::CONTEXTO[1], 'otros' => '#d9d1c4'];
    $opcion = 'flex min-h-[2.75rem] cursor-pointer items-center border-2 border-tinta px-3 font-rotulo text-sm font-bold peer-checked:bg-tinta peer-checked:text-papel peer-focus-visible:ring-2 peer-focus-visible:ring-sol peer-focus-visible:ring-offset-2';
@endphp

{{-- Antes del componente: el layout pinta el stack al cerrarse --}}
@push('final')
    @vite('resources/js/datos.js')
@endpush

<x-datos.pagina :seccion="$seccion" :columnas="$columnas"
    bajada="Cuánto recibe y cuánto gasta la Municipalidad de Valparaíso, de dónde viene la plata y en qué se usa, año por año, en pesos de cada año o de hoy, y comparada con otras comunas grandes."
    :indice="['explorador' => 'Año por año', 'en-el-tiempo' => 'En el tiempo', 'comparacion' => 'Otras comunas', 'planes' => 'Planes', 'participacion' => 'Participación', 'glosario' => 'Glosario', 'metodo' => 'Cómo lo hicimos']">

    {{-- Lo principal, en palabras --}}
    <section class="grid gap-x-12 gap-y-6 py-12 grid-cols-1 lg:grid-cols-12" aria-label="Resumen">
        <div class="space-y-3 text-xl leading-snug lg:col-span-8">
            <p>En {{ $ano }} la Municipalidad recibió <strong>{{ Grafico::pesos($ingreso) }}</strong> y comprometió gastos por
                <strong>{{ Grafico::pesos($gasto) }}</strong>. Es {{ Grafico::pesos($habitante * 1000) }} por habitante, según SINIM.</p>
            <p>De cada 100 pesos que recibe, solo {{ Grafico::numero(round($proporcion[$ano])) }} los recauda ella misma (en {{ $anoProporcion }} eran
                {{ Grafico::numero(round($proporcion[$anoProporcion])) }}). En {{ $masPropios['comuna'] }} son {{ Grafico::numero(round($masPropios['propios'])) }}.
                El resto llega del Fondo Común Municipal y de transferencias de otros organismos del Estado.</p>
        </div>
    </section>

    {{-- Explorador: sin JavaScript se ven las cifras del último año; con él, se elige año, pesos y medida --}}
    <section id="explorador" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-explorador"
        data-explorador data-colores='@json($colores)'>
        <script type="application/json" data-datos>@json($explorador)</script>

        <div class="flex flex-wrap items-end justify-between gap-6">
            <h2 id="titulo-explorador" class="titular text-4xl">Año por año</h2>
            <p class="menor max-w-md">Montos de SINIM. «Pesos de {{ $explorador['base'] }}» y «por habitante» son cálculos de El Pionero: ver <a href="#metodo" class="font-bold text-tinta underline decoration-rojo decoration-2 underline-offset-4">cómo lo hicimos</a>.</p>
        </div>

        <form class="mt-6 space-y-4" data-controles hidden aria-label="Elegir qué mostrar">
            <fieldset>
                <legend class="antetitulo">Año</legend>
                <div class="mt-2 flex flex-wrap gap-1">
                    @foreach ($explorador['anos'] as $a)
                        <label><input type="radio" name="ano" value="{{ $a }}" class="peer sr-only" @checked($a === $ano)><span class="{{ $opcion }} tabular-nums">{{ $a }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            <div class="flex flex-wrap gap-x-8 gap-y-4">
                <fieldset>
                    <legend class="antetitulo">Pesos</legend>
                    <div class="mt-2 flex gap-1">
                        <label><input type="radio" name="pesos" value="corrientes" class="peer sr-only" checked><span class="{{ $opcion }}">De cada año</span></label>
                        <label><input type="radio" name="pesos" value="{{ $explorador['base'] }}" class="peer sr-only"><span class="{{ $opcion }}">De {{ $explorador['base'] }}</span></label>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="antetitulo">Medida</legend>
                    <div class="mt-2 flex gap-1">
                        <label><input type="radio" name="medida" value="total" class="peer sr-only" checked><span class="{{ $opcion }}">Total</span></label>
                        <label><input type="radio" name="medida" value="habitante" class="peer sr-only"><span class="{{ $opcion }}">Por habitante</span></label>
                    </div>
                </fieldset>
            </div>
        </form>

        <p class="sr-only" aria-live="polite" data-anuncio></p>

        <div class="mt-8 grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
            <x-datos.cifra rotulo="Ingresos" :valor="Grafico::pesos($ingreso)" :contexto="'Ingreso total percibido en ' . $ano . '.'" data-cifra="ingreso" chica />
            <x-datos.cifra rotulo="Gastos" :valor="Grafico::pesos($gasto)" :contexto="'Gasto total devengado en ' . $ano . '.'" data-cifra="gasto" chica />
            <x-datos.cifra rotulo="Diferencia" :valor="Grafico::pesos($ingreso - $gasto)" contexto="Ingresos menos gastos. No es el déficit oficial: ver el glosario." data-cifra="diferencia" chica />
            <x-datos.cifra rotulo="Recauda ella misma" :valor="Grafico::numero($propios / $ingreso * 100, 1)" unidad="%" :contexto="'De sus ingresos de ' . $ano . ' (ingresos propios permanentes).'" data-cifra="propios" chica />
        </div>

        <div class="mt-12 grid gap-x-12 gap-y-12 lg:grid-cols-2" data-interactivo hidden>
            <div>
                <h3 class="font-lectura text-2xl font-semibold leading-tight">De dónde viene la plata</h3>
                <p class="menor mt-1">Toca una parte para ver de qué está hecha.</p>
                <div class="mt-4 flex h-10 w-full" aria-hidden="true" data-barra></div>
                <ul class="mt-4 divide-y divide-filete border-y border-filete" data-partes></ul>
                <p class="mt-4 text-lg leading-snug" data-de-cada></p>
            </div>
            <div>
                <h3 class="font-lectura text-2xl font-semibold leading-tight">En qué se gasta</h3>
                <p class="menor mt-1">Gasto por área de gestión, de mayor a menor. Las seis suman el gasto total.</p>
                <ul class="mt-4 space-y-3" data-areas></ul>
                <p class="menor mt-6 border-t border-filete pt-3" data-salud></p>
            </div>
        </div>
    </section>

    {{-- Las series completas (también es lo que se ve sin JavaScript) --}}
    <section id="en-el-tiempo" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-tiempo">
        <h2 id="titulo-tiempo" class="titular text-4xl">En el tiempo</h2>
        <p class="mt-3 max-w-2xl text-lg leading-snug text-gris">{{ $anoInicio }} a {{ $ano }}, en pesos de cada año, como los publica SINIM. Cada gráfico trae su tabla y su CSV.</p>
        <div class="mt-8 grid gap-x-12 gap-y-12 lg:grid-cols-2">
            @foreach (['municipio-balance', 'municipio-ingresos-montos', 'municipio-ingresos', 'municipio-ingresos-propios', 'municipio-fcm', 'municipio-gastos-areas', 'municipio-gastos-programas', 'municipio-salud', 'municipio-por-habitante'] as $clave)
                <x-datos.grafico :indicador="$d($clave)" />
            @endforeach
        </div>
    </section>

    {{-- Comparación con otras comunas grandes --}}
    <section id="comparacion" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-comparacion">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 id="titulo-comparacion" class="titular text-4xl">Otras comunas</h2>
                <p class="mt-4 text-lg leading-snug">En {{ $ano }} la Municipalidad de Valparaíso recibió {{ Grafico::pesos($valpo['ingreso'] * 1000) }}, y la de Viña del Mar,
                    {{ Grafico::pesos($vecina['ingreso'] * 1000) }}. Pero Valparaíso recauda por sí misma el {{ Grafico::numero($valpo['propios'], 1) }} % de sus ingresos,
                    y Viña del Mar, el {{ Grafico::numero($vecina['propios'], 1) }} %.@if ($masFcm) Ninguna de las otras depende tanto del Fondo Común Municipal ({{ Grafico::numero($valpo['fcm'], 1) }} %).@endif</p>
            </div>
            <div class="lg:col-span-8">
                <div class="overflow-x-auto">
                    <table class="tabla" data-ordenable>
                        <caption class="sr-only">Finanzas municipales de Valparaíso y otras comunas, {{ $ano }}. Toca un encabezado para ordenar.</caption>
                        <thead>
                            <tr>
                                @foreach (['comuna' => 'Comuna', 'ingreso' => 'Ingreso (mill. $)', 'gasto' => 'Gasto (mill. $)', 'habitante' => 'Por habitante (miles $)', 'propios' => 'Propios (%)', 'fcm' => 'FCM (%)', 'transferencias' => 'Transf. (%)'] as $columna => $nombre)
                                    <th scope="col" class="{{ $columna === 'comuna' ? '' : 'text-right' }}" aria-sort="none">
                                        <button type="button" class="font-bold underline decoration-filete underline-offset-4 hover:decoration-rojo" data-ordenar="{{ $loop->index }}">{{ $nombre }}</button>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($comunas as $fila)
                                <tr class="{{ $loop->first ? 'font-bold text-rojo-texto' : '' }}">
                                    <th scope="row" class="!whitespace-normal !border-b !border-filete !text-[0.9375rem] {{ $loop->first ? '!text-rojo-texto' : '!font-normal !text-tinta' }}" data-valor="{{ $fila['comuna'] }}">{{ $fila['comuna'] }}</th>
                                    <td class="text-right tabular-nums" data-valor="{{ $fila['ingreso'] }}">{{ Grafico::numero($fila['ingreso'] / 1000) }}</td>
                                    <td class="text-right tabular-nums" data-valor="{{ $fila['gasto'] }}">{{ Grafico::numero($fila['gasto'] / 1000) }}</td>
                                    <td class="text-right tabular-nums" data-valor="{{ $fila['habitante'] }}">{{ Grafico::numero($fila['habitante']) }}</td>
                                    <td class="text-right tabular-nums" data-valor="{{ $fila['propios'] }}">{{ Grafico::numero($fila['propios'], 1) }}</td>
                                    <td class="text-right tabular-nums" data-valor="{{ $fila['fcm'] }}">{{ Grafico::numero($fila['fcm'], 1) }}</td>
                                    <td class="text-right tabular-nums" data-valor="{{ $fila['transferencias'] }}">{{ Grafico::numero($fila['transferencias'], 1) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="menor mt-3">Año {{ $ano }}. Ingreso total percibido y gasto total devengado; por habitante, la disponibilidad presupuestaria de SINIM.</p>
                <div class="mt-10 space-y-12">
                    <x-datos.grafico :indicador="$porcentajes" />
                    <x-datos.grafico :indicador="$porHabitante" />
                    <x-datos.grafico :indicador="$montos" />
                </div>
            </div>
        </div>
    </section>

    <section id="planes" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-planes">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 id="titulo-planes" class="titular text-4xl">Planes</h2>
                @php $planes = $d('municipio-planificacion'); @endphp
                <p class="mt-4 text-lg leading-snug">El Plan Regulador que decide qué se construye y dónde es de <strong>{{ $planes['filas'][0][1] }}</strong>:
                    desde entonces se ha modificado por sectores con {{ $planes['filas'][1][1] }} seccionales.</p>
            </div>
            <div class="lg:col-span-8">
                <x-datos.grafico :indicador="$planes" />
            </div>
        </div>
    </section>

    <section id="participacion" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-participacion">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 id="titulo-participacion" class="titular text-4xl">Participación</h2>
                @php
                    $part = $d('participacion-elecciones');
                    $ultima = last($part['series'][0]['puntos']);
                    $region = last($part['series'][1]['puntos']);
                @endphp
                <p class="mt-4 text-lg leading-snug">En la elección {{ Str::lower($ultima[0]) }} votó el <strong>{{ Datos::formato($part, $ultima[1]) }} %</strong> del padrón comunal,
                    {{ Grafico::numero($region[1] - $ultima[1], 1) }} puntos menos que en la región.</p>
            </div>
            <div class="lg:col-span-8">
                <x-datos.grafico :indicador="$part" />
            </div>
        </div>
    </section>

    <section id="glosario" class="scroll-mt-16 border-t-2 border-tinta py-12" aria-labelledby="titulo-glosario">
        <div class="grid gap-x-12 gap-y-8 grid-cols-1 lg:grid-cols-12">
            <h2 id="titulo-glosario" class="titular text-4xl lg:col-span-4">Glosario</h2>
            <dl class="grid gap-x-10 gap-y-6 text-lg leading-snug sm:grid-cols-2 lg:col-span-8">
                <div>
                    <dt class="font-rotulo font-bold">Ingresos propios permanentes</dt>
                    <dd class="mt-1">Lo que la Municipalidad recauda cada año por sí misma: contribuciones (su parte del impuesto territorial), permisos de circulación,
                        patentes, derechos de aseo, otros derechos, rentas de la propiedad, licencias de conducir, multas e intereses y concesiones (Revista SINIM 2025).</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Fondo Común Municipal</dt>
                    <dd class="mt-1">Según la Constitución, un «mecanismo de redistribución solidaria de los ingresos propios entre las municipalidades del país».
                        Se reparte 25 % en partes iguales, 10 % según pobreza, 30 % según predios exentos de contribuciones y 35 % según ingresos propios.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Transferencias</dt>
                    <dd class="mt-1">Dinero que llega de otros organismos públicos, por ejemplo para programas sociales.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Percibido y devengado</dt>
                    <dd class="mt-1">Ingreso percibido es lo que efectivamente entró. Gasto devengado es lo que se comprometió en el año, se haya pagado o no.
                        Por eso la diferencia entre ambos no es el déficit oficial, que calcula la Contraloría.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Áreas de gestión</dt>
                    <dd class="mt-1">Desde 2012 las municipalidades separan su gasto en seis áreas: gestión interna, servicios a la comunidad (como aseo, alumbrado público y señalética),
                        actividades municipales, programas sociales, recreacionales y culturales (Decreto 854 de Hacienda). La norma no detalla qué entra en cada una.</dd>
                </div>
                <div>
                    <dt class="font-rotulo font-bold">Deuda flotante</dt>
                    <dd class="mt-1">Lo que al cierre del año se devengó y no se pagó. Según SINIM, «no es deuda acumulada ni vencida del municipio». Aún no la publicamos (ver abajo).</dd>
                </div>
            </dl>
        </div>
    </section>

    <x-slot:metodo>
        <p>Los montos son los del Sistema Nacional de Información Municipal (SINIM, SUBDERE), tal como los publica la BCN en sus reportes comunales.
            Para cada año usamos el reporte más reciente que lo trae. Los montos parten en {{ $anoInicio }}: antes, la BCN solo publicaba porcentajes.</p>
        <p><strong>Pesos de {{ $explorador['base'] }}</strong> (cálculo de El Pionero): monto del año × IPC de {{ $explorador['base'] }} ÷ IPC de ese año, con el IPC promedio anual
            de la serie empalmada del Banco Central. Así se comparan años con distinta inflación.</p>
        <p><strong>Por habitante</strong> (cálculo de El Pionero): monto ÷ población proyectada por el INE para ese año, la misma que usa SINIM.
            Esas proyecciones parten del Censo 2017; el Censo 2024 contó menos gente ({{ Grafico::numero(last(Datos::indicador('poblacion-historica')['series'][1]['puntos'])[1]) }}
            frente a {{ Grafico::numero($explorador['poblacion'][2024]) }} proyectados), así que el monto real por persona es algo mayor.</p>
        <p><strong>Otros ingresos</strong> (cálculo de El Pionero): el ingreso total menos ingresos propios, Fondo Común y transferencias.</p>
        <p><strong>Salud:</strong> {{ $d('municipio-salud')['nota'] }}</p>
        <p><strong>Lo que falta:</strong> la deuda de la Municipalidad (deuda flotante e informes de la Contraloría), la dotación de personal, la inversión,
            el presupuesto participativo y el consejo comunal de la sociedad civil (COSOC). Si tienes datos públicos de alguno, escríbenos.</p>
    </x-slot:metodo>

</x-datos.pagina>
