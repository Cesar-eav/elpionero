<?php

namespace App\Console\Commands;

use App\Support\Datos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Para actualizar Data Valparaíso: baja el Reporte Comunal de la BCN de un año y deja sus tablas en texto en
 * storage/app/datos-crudos/bcn-{año}.txt (otra comuna: bcn-{año}-{código}.txt), para comparar con los JSON de resources/data/valparaiso. No cambia
 * ningún dato: las cifras se copian a mano, revisando cada una (ver docs/DATOS.md).
 */
class DatosBcn extends Command
{
    protected $signature = 'datos:bcn {anno : Año del reporte, p. ej. 2027} {--comuna=5101 : Código de la comuna}';

    protected $description = 'Baja las tablas del Reporte Comunal de la BCN para revisar Data Valparaíso';

    public function handle(): int
    {
        $anno = (int) $this->argument('anno');
        $url = "https://www.bcn.cl/siit/reportescomunales/comunas_v.html?anno={$anno}&idcom={$this->option('comuna')}";

        // Sin agente de navegador la BCN responde vacío
        $respuesta = Http::timeout(60)->withUserAgent('Mozilla/5.0 (compatible; DataValparaiso/1.0)')->get($url);
        if (! $respuesta->successful() || ! str_contains($respuesta->body(), '<table')) {
            $this->error("La BCN no entregó el reporte {$anno} ({$respuesta->status()}).");

            return self::FAILURE;
        }

        $tablas = self::tablas($respuesta->body());
        // Si el año no existe, la BCN muestra el último reporte: se avisa
        if (! str_contains($respuesta->body(), "Reporte Comunal | {$anno}") && ! str_contains($respuesta->body(), (string) $anno)) {
            $this->warn("Ojo: puede que el reporte {$anno} no exista y la BCN haya mostrado otro año.");
        }

        $texto = "Fuente: {$url}\nBajado: " . now()->toDateTimeString() . "\n\n" . implode("\n\n", $tablas) . "\n";
        // Valparaíso queda como bcn-{año}.txt; las comunas de comparación, con su código
        $comuna = (string) $this->option('comuna');
        $ruta = 'datos-crudos/bcn-' . $anno . ($comuna === '5101' ? '' : "-{$comuna}") . '.txt';
        Storage::disk('local')->put($ruta, $texto);

        $this->info(count($tablas) . " tablas en storage/app/{$ruta}");
        $this->line('Indicadores que citan la BCN: ' . Datos::todos()
            ->filter(fn ($d) => collect($d['fuentes'])->contains(fn ($f) => str_contains($f['url'], 'bcn.cl')))
            ->keys()->implode(', '));

        return self::SUCCESS;
    }

    /**
     * Cada tabla como texto: título (el texto que la precede), filas separadas por « | » y su fuente.
     *
     * @return array<int, string>
     */
    public static function tablas(string $html): array
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $xpath = new \DOMXPath($dom);
        $limpio = fn (?string $t) => trim(preg_replace('/\s+/u', ' ', (string) $t));

        $salida = [];
        foreach ($dom->getElementsByTagName('table') as $i => $tabla) {
            $titulo = $limpio($xpath->evaluate('string((preceding::*[self::h1 or self::h2 or self::h3 or self::h4 or self::p or self::span][string-length(normalize-space()) > 15])[last()])', $tabla));
            $fuente = $limpio($xpath->evaluate("string((following::*[starts-with(normalize-space(), 'Fuente')])[1])", $tabla));

            $filas = [];
            foreach ($xpath->query('.//tr', $tabla) as $tr) {
                $celdas = [];
                foreach ($xpath->query('./th|./td', $tr) as $celda) {
                    $celdas[] = $limpio($celda->textContent);
                }
                if (array_filter($celdas, fn ($c) => $c !== '')) {
                    $filas[] = implode(' | ', $celdas);
                }
            }

            $salida[] = "## [{$i}] {$titulo}\n" . implode("\n", $filas) . ($fuente ? "\n   {$fuente}" : '');
        }

        return $salida;
    }
}
