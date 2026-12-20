@php
    $puerto = $d('puerto-toneladas');
    [$ano, $t] = $D::ultimo($puerto);
    [$anoAntes, $tAntes] = $D::anterior($puerto);
    $record = collect($puerto['series'][0]['puntos'])->sortByDesc(1)->first();
@endphp
<p>En {{ $ano }} los terminales movilizaron <strong>{{ $G::numero($t, 1) }} millones</strong> de toneladas, {{ $G::conSigno($G::variacion($tAntes, $t)) }} %
    que en {{ $anoAntes }}, pero todavía {{ $G::numero(abs($G::variacion($record[1], $t)), 1) }} % bajo el récord de {{ $record[0] }} ({{ $G::numero($record[1], 1) }} millones).</p>
