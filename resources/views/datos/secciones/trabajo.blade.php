@php
    $trab = $d('trabajadores-total');
    [$ano, $empleo] = $D::ultimo($trab);
    $max = collect($trab['series'][0]['puntos'])->sortByDesc(1)->first();
    $rubros = $d('trabajadores-rubro')['series'][0]['puntos'];
    $empresas = $d('empresas-total');
    [$anoE, $nE] = $D::ultimo($empresas);
    [$anoE0, $nE0] = $empresas['series'][0]['puntos'][0];
@endphp
<p>Las empresas con domicilio en Valparaíso informaron <strong>{{ $G::numero($empleo) }}</strong> trabajadores en {{ $ano }},
    {{ $G::numero(abs($G::variacion($max[1], $empleo)), 1) }} % menos que en {{ $max[0] }}, el mejor año de la serie.</p>
<p>{{ $rubros[0][0] }}, donde entra el puerto, es el rubro que más emplea; le siguen {{ Str::lower($rubros[1][0]) }} y
    {{ Str::lower($rubros[2][0]) }}. Las empresas, en cambio, siguen aumentando: {{ $G::numero($nE) }} en {{ $anoE }},
    {{ $G::conSigno($G::variacion($nE0, $nE)) }} % desde {{ $anoE0 }}.</p>
<p class="menor">La cesantía del Gran Valparaíso (INE) se suma pronto.</p>
