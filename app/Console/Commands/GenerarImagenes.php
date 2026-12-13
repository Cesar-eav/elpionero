<?php

namespace App\Console\Commands;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Models\Entrevista;
use App\Models\Revista;
use App\Support\Imagen;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerarImagenes extends Command
{
    protected $signature = 'elpionero:imagenes';

    protected $description = 'Genera de antemano las versiones livianas de fotos y portadas (si no, se crean en la primera visita)';

    public function handle(): int
    {
        $retratos = Columnista::whereNotNull('foto')->pluck('foto')
            ->concat(CableATierra::pluck('autores')->flatten(1)->pluck('foto'));
        $fotos = CableATierra::all()->toBase()->concat(Articulo::all(['id', 'imagen', 'imagen_desktop']))->flatMap(fn ($c) => [$c->imagen, $c->imagen_desktop])
            ->concat(Entrevista::all()->flatMap(fn ($e) => [$e->imagen, $e->imagen_desktop]))
            ->concat(Revista::pluck('portada'));

        $trabajos = $retratos->filter()->unique()->crossJoin([160, 480])
            ->concat($fotos->filter()->unique()->crossJoin([...Imagen::ANCHOS, Imagen::SOCIAL]));

        $listas = 0;
        $fallidas = collect();
        $this->withProgressBar($trabajos, function (array $trabajo) use (&$listas, $fallidas) {
            [$ruta, $tamano] = $trabajo;
            if (! Imagen::admite($ruta, $tamano) || ! Storage::disk('public')->exists($ruta) || Imagen::generar($ruta, $tamano) === $ruta) {
                $fallidas->push($ruta);

                return;
            }
            $listas++;
        });

        $this->newLine(2);
        $this->info("{$listas} versiones listas.");
        $fallidas->unique()->each(fn ($ruta) => $this->warn("Se usará la original: {$ruta}"));

        return self::SUCCESS;
    }
}
