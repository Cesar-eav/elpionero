<?php

namespace App\Support;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Tema;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Todas las columnas visibles del sitio, de la más nueva a la más antigua: las de la revista
 * (Articulo) y las de Cable a Tierra en una sola lista. Para el lector son lo mismo.
 */
class Columnas
{
    /** @return Collection<int, Articulo|CableATierra> */
    public static function todas(): Collection
    {
        $revista = Articulo::publicadas()->with(['revista.tema', 'columnista', 'coautores', 'tema'])->get();
        $cable = CableATierra::publicadas()->with('tema')->get();

        return $revista->toBase()->concat($cable)
            ->sort(fn ($a, $b) => [$b->fecha()?->timestamp, $b->created_at] <=> [$a->fecha()?->timestamp, $a->created_at])
            ->values();
    }

    public static function paginadas(Collection $columnas, int $porPagina = 18): LengthAwarePaginator
    {
        $pagina = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $columnas->forPage($pagina, $porPagina)->values(),
            $columnas->count(),
            $porPagina,
            $pagina,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => request()->except('page')],
        );
    }

    /** Otras columnas para seguir leyendo: primero las del mismo tema, después las más nuevas */
    public static function relacionadas(Articulo|CableATierra $columna, int $cantidad = 3): Collection
    {
        $otras = self::todas()->reject(fn ($c) => $c->is($columna));
        $tema = $columna->temaEfectivo()?->id;

        [$mismoTema, $resto] = $otras->partition(fn ($c) => $tema && $c->temaEfectivo()?->id === $tema);

        return $mismoTema->concat($resto)->take($cantidad)->values();
    }

    /** Quiénes firman, con sus columnas, desde la firma más reciente: [['firma', 'columnas'], …] */
    public static function porFirma(Collection $columnas): Collection
    {
        $lista = [];

        foreach ($columnas as $columna) {
            foreach ($columna->firmas() as $firma) {
                if ($firma['casa'] ?? false) {
                    continue; // las notas de El Pionero no son de una persona
                }
                $lista[$firma['nombre']] ??= ['firma' => $firma, 'columnas' => collect()];
                $lista[$firma['nombre']]['columnas']->push($columna);
            }
        }

        return collect(array_values($lista));
    }

    /** Temas que tienen al menos una columna: [['tema', 'total', 'ultima', 'columnas'], …] */
    public static function porTema(Collection $columnas): Collection
    {
        $grupos = $columnas->groupBy(fn ($c) => $c->temaEfectivo()?->id ?? 0);

        return Tema::orderBy('orden')->orderBy('nombre')->get()
            ->filter(fn (Tema $t) => $grupos->has($t->id))
            ->map(fn (Tema $t) => ['tema' => $t, 'total' => $grupos[$t->id]->count(), 'ultima' => $grupos[$t->id]->first(), 'columnas' => $grupos[$t->id]])
            ->values();
    }
}
