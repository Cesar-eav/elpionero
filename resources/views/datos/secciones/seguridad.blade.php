@php
    $vida = $d('delitos-vida');
    $dmcs = $d('delitos-dmcs');
    $ultimo = $D::ultimo($vida);
@endphp
<p>En {{ $ultimo[0] }} hubo <strong>{{ $D::formato($vida, $ultimo[1]) }}</strong> denuncias por delitos contra la vida o la integridad de las personas
    por cada 100.000 habitantes, {{ $G::numero(($ultimo[1] / $D::ultimo($vida, 2)[1] - 1) * 100, 0) }} % más que en el país.</p>
<p>Entre 2014 y 2019 la tasa de delitos de mayor connotación social de la comuna fue más de 1,5 veces la del país todos los años.</p>
