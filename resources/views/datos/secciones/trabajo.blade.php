@php
    $des = $d('desocupacion');
    [$anoD, $gran] = $D::ultimo($des, 2);
    $pais = collect($des['series'][0]['puntos'])->mapWithKeys(fn ($p) => [$p[0] => $p[1]]);
    $region = collect($des['series'][1]['puntos'])->mapWithKeys(fn ($p) => [$p[0] => $p[1]]);
    // Desde qué año la región queda bajo el país sin volver a pasarlo
    $bajo = $region->keys()->reverse()->takeWhile(fn ($a) => $region[$a] < $pais[$a])->last();
    $picoRegion = $region->sort()->keys()->last();
    $picoGran = collect($des['series'][2]['puntos'])->sortByDesc(1)->first();
    // Trimestres móviles: el último publicado contra el mismo trimestre un año antes (12 puntos atrás)
    $men = $d('desocupacion-mensual');
    $hace = fn ($s) => [last($s['puntos']), $s['puntos'][count($s['puntos']) - 13] ?? null];
    [[$perU, $granU], $granA] = $hace($men['series'][2]);
    [[, $regU], $regA] = $hace($men['series'][1]);
    [[, $paisU], $paisA] = $hace($men['series'][0]);
    [[, $infU], $infA] = $hace($d('informalidad')['series'][0]);
    $cambio = fn ($desde, $hasta) => $hasta > $desde ? 'subió a' : ($hasta < $desde ? 'bajó a' : 'se mantuvo en');
    $trab = $d('trabajadores-total');
    [$ano, $empleo] = $D::ultimo($trab);
    $max = collect($trab['series'][0]['puntos'])->sortByDesc(1)->first();
    $rubros = $d('trabajadores-rubro')['series'][0]['puntos'];
    $empresas = $d('empresas-total');
    [$anoE, $nE] = $D::ultimo($empresas);
    [$anoE0, $nE0] = $empresas['series'][0]['puntos'][0];
@endphp
<p>En octubre-diciembre de {{ $anoD }} la desocupación del Gran Valparaíso fue de <strong>{{ $G::numero($gran, 1) }} %</strong>,
    cerca de la región ({{ $G::numero($region[$anoD], 1) }} %) y del país ({{ $G::numero($pais[$anoD], 1) }} %).
    @if ($bajo && $region->keys()->filter(fn ($a) => $a < $bajo)->every(fn ($a) => $region[$a] > $pais[$a]))
        La región estuvo sobre el promedio nacional hasta {{ $bajo - 1 }}, con un máximo de {{ $G::numero($region[$picoRegion], 1) }} % en {{ $picoRegion }};
        desde {{ $bajo }} está bajo él.
    @endif
    El Gran Valparaíso tuvo su peor cifra en {{ $picoGran[0] }}: {{ $G::numero($picoGran[1], 1) }} %.</p>
@if ($granA && $regA && $paisA)
    <p>En el último trimestre publicado, {{ $perU }}, la desocupación del Gran Valparaíso {{ $cambio($granA[1], $granU) }}
        <strong>{{ $G::numero($granU, 1) }} %</strong>, desde {{ $G::numero($granA[1], 1) }} % un año antes. En la región pasó de
        {{ $G::numero($regA[1], 1) }} % a {{ $G::numero($regU, 1) }} %, y en el país, de {{ $G::numero($paisA[1], 1) }} % a {{ $G::numero($paisU, 1) }} %.
        @if ($infA)
            La ocupación informal de la región pasó de {{ $G::numero($infA[1], 1) }} % a {{ $G::numero($infU, 1) }} %.
        @endif
    </p>
@endif
<p>Las empresas con domicilio en Valparaíso informaron <strong>{{ $G::numero($empleo) }}</strong> trabajadores en {{ $ano }},
    {{ $G::numero(abs($G::variacion($max[1], $empleo)), 1) }} % menos que en {{ $max[0] }}, el mejor año de la serie.</p>
<p>{{ $rubros[0][0] }}, donde entra el puerto, es el rubro que más emplea; le siguen {{ Str::lower($rubros[1][0]) }} y
    {{ Str::lower($rubros[2][0]) }}. Las empresas, en cambio, siguen aumentando: {{ $G::numero($nE) }} en {{ $anoE }},
    {{ $G::conSigno($G::variacion($nE0, $nE)) }} % desde {{ $anoE0 }}.</p>
<p class="menor">El INE no mide la desocupación por comuna: el Gran Valparaíso (Valparaíso, Viña del Mar, Concón, Quilpué y Villa Alemana) es lo más cercano.</p>
