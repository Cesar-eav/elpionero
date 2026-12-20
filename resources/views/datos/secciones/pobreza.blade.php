@php
    $casen = $d('pobreza-casen');
    $actual = $d('pobreza-actual');
    [$a0, $r0] = $actual['series'][1]['puntos'][0];
    [$a1, $r1] = $D::ultimo($actual, 1);
    $pandemia = collect($actual['series'][1]['puntos'])->firstWhere(0, 2020);
    $largo = $d('pobreza-largo-plazo');
    [$l0, $lr0] = $largo['series'][1]['puntos'][0];
    $serie = $d('pobreza-serie');
@endphp
<p>Uno de cada cinco porteños vive en pobreza por ingresos (<strong>{{ $D::formato($casen, $D::valor($casen, 'Pobreza por ingresos')) }} %</strong>),
    más que en la región y en el país. La pobreza multidimensional, que mira además vivienda, salud, educación y trabajo, llega al
    {{ $D::formato($casen, $D::valor($casen, 'Pobreza multidimensional')) }} %.</p>
<p>Medida igual todos los años, la pobreza de la región bajó de {{ $D::formato($actual, $r0) }} % en {{ $a0 }} a
    <strong>{{ $D::formato($actual, $r1) }} %</strong> en {{ $a1 }}, con un salto a {{ $D::formato($actual, $pandemia[1]) }} % en la pandemia.
    En {{ $l0 }}, con la medición de entonces, era pobre el {{ $D::formato($largo, $lr0) }} % de la región.</p>
<p>La comuna bajó de {{ $D::formato($serie, $serie['series'][0]['puntos'][0][1]) }} % en 2011 a {{ $D::formato($serie, $D::ultimo($serie)[1]) }} %
    en 2022 con la medición anterior, y en 2022 quedó otra vez sobre el promedio del país.</p>
<p class="menor">La CASEN cambió dos veces su forma de medir (2013 y 2024): cada gráfico usa una sola, y no se comparan entre sí.</p>
