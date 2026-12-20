<?php

namespace App\Http\Controllers;

use App\Support\Columnas;
use App\Support\Datos;
use Illuminate\Support\Collection;

/** Data Valparaíso: la ficha de la ciudad en cifras, una página por indicador y la descarga en CSV */
class DatosController extends Controller
{
    public function index()
    {
        $columnas = $this->columnasPorTema();

        return view('datos.index', [
            'secciones' => Datos::secciones()->map(fn ($s) => $s + ['columnas' => $this->columnasDe($s['temas'], $columnas)]),
        ]);
    }

    public function show(string $clave)
    {
        $indicador = Datos::indicador($clave) ?? abort(404);
        $seccion = Datos::seccionDe($clave);

        return view('datos.show', [
            'indicador' => $indicador,
            'seccion' => $seccion,
            'otros' => $seccion ? $seccion['indicadores']->reject(fn ($i) => $i['clave'] === $clave)->values() : collect(),
            'columnas' => $seccion ? $this->columnasDe($seccion['temas'], $this->columnasPorTema()) : collect(),
        ]);
    }

    public function csv(string $clave)
    {
        $indicador = Datos::indicador($clave) ?? abort(404);

        return response(Datos::csv($indicador), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"data-valparaiso-{$clave}.csv\"",
        ]);
    }

    /** Columnas publicadas agrupadas por el slug de su tema */
    private function columnasPorTema(): Collection
    {
        return Columnas::todas()->groupBy(fn ($c) => $c->temaEfectivo()?->slug ?? '');
    }

    /** Las dos columnas más nuevas de los temas de una sección */
    private function columnasDe(array $temas, Collection $porTema): Collection
    {
        return collect($temas)->flatMap(fn ($t) => $porTema->get($t, collect()))
            ->unique(fn ($c) => $c::class . $c->id)
            ->sortByDesc(fn ($c) => $c->fecha()?->timestamp)
            ->take(2)
            ->values();
    }
}
