@php
    $balance = $d('municipio-balance');
    [$anoMonto, $ingreso] = $D::ultimo($balance, 0);
    [, $gasto] = $D::ultimo($balance, 1);
    $ing = $d('municipio-ingresos');
    [$ano, $propios] = $D::ultimo($ing, 0);
    [$ano0, $propios0] = $ing['series'][0]['puntos'][0];
    $part = $d('participacion-elecciones');
    $ultima = last($part['series'][0]['puntos']);
    $region = last($part['series'][1]['puntos']);
@endphp
{{-- Los montos de municipio-balance van en millones de pesos (el JSON los trae en miles: `dividir`) --}}
<p>En {{ $anoMonto }} la Municipalidad recibió <strong>{{ $G::pesos($ingreso * 1e6) }}</strong> y comprometió gastos por {{ $G::pesos($gasto * 1e6) }}.</p>
<p>En {{ $ano0 }}, {{ $G::numero(round($propios0)) }} de cada 100 pesos que recibía eran ingresos propios
    (contribuciones, patentes, permisos de circulación); en {{ $ano }}, <strong>{{ $G::numero(round($propios)) }}</strong>. Cada vez depende más
    del Fondo Común Municipal, el fondo que reparte entre comunas parte de lo que recaudan todas.</p>
<p>En la elección {{ Str::lower($ultima[0]) }} votó el <strong>{{ $D::formato($part, $ultima[1]) }} %</strong> del padrón comunal,
    {{ $G::numero($region[1] - $ultima[1], 1) }} puntos menos que en la región.</p>
