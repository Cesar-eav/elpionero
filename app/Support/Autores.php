<?php

namespace App\Support;

use App\Models\CableATierra;
use App\Models\Columnista;
use Illuminate\Support\Str;

/**
 * Quienes firman Cable a Tierra se guardan como texto. Si la persona ya es columnista o firmó otra
 * columna con foto, se reutilizan su ficha y su retrato.
 */
class Autores
{
    /** @return array{nombre: string, oficio: ?string, foto: ?string, enlace: ?string} */
    public static function firma(array $autor): array
    {
        $nombre = trim($autor['nombre'] ?? '');
        $oficio = trim($autor['oficio'] ?? '');

        // «Nombre — oficio» en un solo campo (así se escribía antes de que existiera el oficio)
        if ($oficio === '' && preg_match('/^(.{3,60}?)\s+[—–-]\s+(.+)$/u', $nombre, $m)) {
            [$nombre, $oficio] = [$m[1], rtrim(trim($m[2]), '.')];
        }

        $conocido = self::conocidos()[self::clave($nombre)] ?? [];

        return [
            'nombre' => $nombre,
            'oficio' => $oficio ?: ($conocido['oficio'] ?? null),
            'foto'   => ($autor['foto'] ?? null) ?: ($conocido['foto'] ?? null),
            'enlace' => $conocido['enlace'] ?? null,
        ];
    }

    private static function conocidos(): array
    {
        return once(function () {
            $lista = [];

            foreach (CableATierra::publicadas()->pluck('autores') as $autores) {
                foreach ($autores ?? [] as $a) {
                    $clave = self::clave($a['nombre']);
                    $lista[$clave] = array_filter(['foto' => $a['foto'] ?? null, 'oficio' => $a['oficio'] ?? null]) + ($lista[$clave] ?? []);
                }
            }

            foreach (Columnista::all() as $c) {
                $clave = self::clave($c->nombre);
                $lista[$clave] = [
                    'foto'   => $c->foto ?: ($lista[$clave]['foto'] ?? null),
                    'oficio' => $c->bio ?: ($lista[$clave]['oficio'] ?? null),
                    'enlace' => $c->enlace(),
                ];
            }

            return $lista;
        });
    }

    private static function clave(string $nombre): string
    {
        return Str::slug(preg_split('/\s+[—–-]\s+/u', $nombre)[0]);
    }
}
