<?php

namespace App\Console\Commands;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Support\Autores;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cable a Tierra pasa a ser de las notas de El Pionero (dic. 2026): los que firma una persona se vuelven
 * columnas de tema libre, con su fecha, imágenes, video y comentarios. El slug no cambia y
 * /cable-a-tierra/{slug} redirige a /articulo/{slug}. Los que no tienen autor se quedan.
 */
class PasarCablesAColumnas extends Command
{
    protected $signature = 'elpionero:cables-a-columnas {--simular : Muestra los cambios sin guardarlos}';

    protected $description = 'Convierte los Cable a Tierra firmados por personas en columnas de tema libre';

    /** Firmas de una misma persona escritas de dos maneras: como aparece => como queda */
    private const MISMA_PERSONA = ['César Andrade' => 'César Andrade Valdebenito'];

    public function handle(): int
    {
        $simular = $this->option('simular');
        $pasados = 0;
        $saltados = 0;

        DB::beginTransaction();

        try {
            foreach (CableATierra::orderBy('id')->get() as $cable) {
                $autores = $cable->autores ?: ($cable->autor ? [['nombre' => $cable->autor]] : []);

                if (! $autores) {
                    continue;
                }
                if (Articulo::where('slug', $cable->slug)->orWhere('titulo', $cable->titulo)->exists()) {
                    $this->warn("  Se salta «{$cable->titulo}»: ya hay una columna con ese título o dirección.");
                    $saltados++;

                    continue;
                }

                $this->pasar($cable, $autores);
                $pasados++;
            }
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $simular ? DB::rollBack() : DB::commit();

        $this->newLine();
        $this->info($simular ? "Simulación: {$pasados} por pasar, no se guardó nada." : "Listo: {$pasados} pasados a columnas.");

        return $saltados ? self::FAILURE : self::SUCCESS;
    }

    private function pasar(CableATierra $cable, array $autores): void
    {
        $firmas = collect($autores)->map(fn ($autor) => $this->ficha($autor))->unique('id')->values();

        $columna = new Articulo;
        $columna->timestamps = false; // conserva las del cable
        $columna->forceFill($cable->only([
            'titulo', 'slug', 'resumen', 'contenido', 'imagen', 'imagen_desktop', 'video_youtube', 'tema_id', 'created_at', 'updated_at',
        ]) + [
            'columnista_id' => $firmas->first()->id,
            // Sin publicar: queda por revisar, y aprobarla la publica
            'estado' => $cable->publicado ? Articulo::APROBADA : Articulo::ENVIADA,
            'enviada_at' => $cable->publicado ? null : $cable->created_at,
            // Es la fecha que se muestra. A mediodía de Chile, para que sea el mismo día en cualquier huso
            'aprobada_at' => $cable->publicado ? $cable->fecha_publicacion->copy()->setTime(15, 0) : null,
        ])->save();

        $columna->coautores()->attach($firmas->skip(1)->mapWithKeys(fn ($f, $orden) => [$f->id => ['orden' => $orden]])->all());

        DB::table('comments')
            ->where('commentable_type', $cable->getMorphClass())->where('commentable_id', $cable->id)
            ->update(['commentable_type' => $columna->getMorphClass(), 'commentable_id' => $columna->id]);

        $cable->delete(); // solo el registro: sus imágenes ahora son de la columna

        $this->line("  «{$columna->titulo}» — " . $firmas->pluck('nombre')->join(', ', ' y ') . ($cable->publicado ? '' : ' (por revisar)'));
    }

    /** La ficha de quien firma, completando lo que le falte; si no tiene, se crea */
    private function ficha(array $autor): Columnista
    {
        $firma = Autores::firma($autor);
        $nombre = self::MISMA_PERSONA[$firma['nombre']] ?? $firma['nombre'];

        $ficha = Columnista::all()->first(fn ($c) => Str::slug($c->nombre) === Str::slug($nombre)) ?? new Columnista(['nombre' => $nombre]);
        $nueva = ! $ficha->exists;

        $ficha->foto = $ficha->foto ?: $firma['foto'];
        $ficha->bio = $ficha->bio ?: $firma['oficio'];
        $ficha->save();

        if ($nueva) {
            $this->line("  Columnista nuevo: {$nombre}");
        }

        return $ficha;
    }
}
