@php
    $censos = $d('poblacion-historica');
    [$ano, $hab] = $D::ultimo($censos, 1);
    [$anoAntes] = $D::anterior($censos, 1);
    [$anoPrimero, $habPrimero] = $censos['series'][0]['puntos'][0];
    $var = $d('poblacion-variacion');
    $edades = $d('poblacion-edades');
    $rasgos = $d('poblacion-rasgos');
@endphp
<p>El Censo {{ $ano }} contó <strong>{{ $G::numero($hab) }}</strong> habitantes en la comuna:
    <strong>{{ $D::formato($var, $D::valor($var, 'Comuna de Valparaíso')) }} %</strong> que en {{ $anoAntes }}, mientras la región creció
    {{ $D::formato($var, $D::valor($var, 'Región de Valparaíso')) }} %.</p>
<p>En {{ $anoPrimero }} la ciudad tenía {{ $G::numero($habPrimero) }} habitantes; creció casi sin pausa hasta 1960 y desde entonces
    se ha movido entre 250 y 300 mil.</p>
<p>Y envejece: hoy viven más personas de 65 años o más ({{ $G::numero($D::valor($edades, '65 años o más', 1)) }}) que menores
    de 15 ({{ $G::numero($D::valor($edades, '0 a 14 años', 1)) }}). En 2017 era al revés. Las personas nacidas fuera de Chile son
    el {{ $D::formato($rasgos, $D::valor($rasgos, 'Nacidas fuera de Chile')) }} %, la mitad que en el país.</p>
