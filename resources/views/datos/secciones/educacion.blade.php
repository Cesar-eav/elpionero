@php
    $esc = $d('escolaridad');
    $simce = $d('simce-2025');
    $mat = $d('matricula');
    $total = fn ($i) => collect($mat['series'][$i]['puntos'])->sum(1);
@endphp
<p>Los porteños estudian en promedio <strong>{{ $D::formato($esc, $D::valor($esc, 'Comuna de Valparaíso')) }} años</strong>, más que en la región
    y el país. Pero en el SIMCE 2025 los colegios de la comuna quedan bajo el promedio nacional en todas las pruebas.</p>
<p>La matrícula escolar bajó de {{ $G::numero($total(0)) }} a {{ $G::numero($total(count($mat['series']) - 1)) }} estudiantes
    entre {{ $mat['series'][0]['nombre'] }} y {{ last($mat['series'])['nombre'] }}.</p>
