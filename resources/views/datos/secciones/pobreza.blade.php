@php
    $casen = $d('pobreza-casen');
    $serie = $d('pobreza-serie');
@endphp
<p>Uno de cada cinco porteños vive en pobreza por ingresos (<strong>{{ $D::formato($casen, $D::valor($casen, 'Pobreza por ingresos')) }} %</strong>),
    más que en la región y en el país. La pobreza multidimensional, que mira además vivienda, salud, educación y trabajo, llega al
    {{ $D::formato($casen, $D::valor($casen, 'Pobreza multidimensional')) }} %.</p>
<p>Con la medición anterior, la pobreza comunal bajó de {{ $D::formato($serie, $serie['series'][0]['puntos'][0][1]) }} % en 2013 a
    {{ $D::formato($serie, $D::ultimo($serie)[1]) }} % en 2022, con un salto en la pandemia; en 2022 quedó otra vez sobre el promedio del país.</p>
