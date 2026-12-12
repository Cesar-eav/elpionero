<?php

namespace App\Console\Commands;

use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Revista;
use App\Models\Tema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Carga inicial del rediseño (dic. 2026): temas, número/edición/PDF de cada revista y oficio de quienes
 * firman Cable a Tierra. Busca por slug, solo rellena lo que está vacío y se puede repetir: no pisa
 * lo que el equipo haya corregido en el panel.
 */
class PrepararRediseno extends Command
{
    protected $signature = 'elpionero:preparar-rediseno {--simular : Muestra los cambios sin guardarlos}';

    protected $description = 'Carga los temas y completa número, edición, PDF y autores para el rediseño';

    /** nombre => descripción, en el orden en que se muestran */
    private const TEMAS = [
        'Ascensores' => 'Transporte público vertical y monumento histórico: por qué están detenidos y cómo recuperarlos.',
        'Patrimonio' => 'Edificios, memoria y gestión del Sitio de Patrimonio Mundial.',
        'Espacio público' => 'Plazas, muros, escaleras y borde costero: los lugares donde la ciudad se encuentra.',
        'Transporte' => 'Micros, trolebuses, ciclovías y cómo se mueve el Puerto.',
        'Reactivación económica' => 'Comercio, barrios y trabajo para volver a ponerse en marcha.',
        'Gestión municipal' => 'Decisiones, deudas y avances de quienes administran la ciudad.',
        'Basura y limpieza' => 'Microbasurales, retiro y responsabilidad compartida.',
    ];

    /** slug => [número, edición, PDF, tema] */
    private const REVISTAS = [
        'como-cambiar-el-destino-de-los-ascensores' => [1, 'Mayo 2025', 'EPDV_MAYO_2025.pdf', 'Ascensores'],
        'la-gestion-del-patrimonio-de-valparaiso-bajo-la-lupa' => [2, 'Junio 2025', 'EPDV_JUNIO_2025.pdf', 'Patrimonio'],
        'es-momento-de-entrar-a-la-lista-del-patrimonio-mundial-en-peligro' => [3, 'Julio 2025', 'EPDV_JULIO_2025.pdf', 'Patrimonio'],
        'soluciones-para-abordar-el-tema-de-la-basura' => [4, 'Agosto 2025', null, 'Basura y limpieza'],
        'soluciones-para-el-transporte-publico-porteno' => [5, 'Septiembre 2025', 'EPDV_SEPTIEMBRE_2025.pdf', 'Transporte'],
        'como-recuperar-los-espacios-publicos-portenos' => [6, 'Octubre 2025', 'EPDV_OCTUBRE_2025.pdf', 'Espacio público'],
        'propuestas-para-una-reactivacion-economica-en-serio' => [7, 'Noviembre 2025', 'EPDV_NOVIEMBRE_2025.pdf', 'Reactivación económica'],
        'a-un-ano-de-la-nueva-administracion-municipal' => [8, 'Diciembre 2025', 'EPDV_DICIEMBRE_2025.pdf', 'Gestión municipal'],
        'especial-paseo-wheelwright-entre-el-potencial-y-el-olvido' => [null, 'Enero 2026', '01_paseo_wWheelwright.pdf', 'Espacio público'],
        'que-hacer-con-los-rayados-en-valparaiso' => [9, 'Abril 2026', 'EPDV_ABRIL_2026_A.pdf', 'Espacio público'],
    ];

    private const CABLE = [
        'escuela-ramon-barros-luco-una-escuela-palacio-para-valparaiso' => 'Patrimonio',
        'memoria-en-disputa-esta-el-municipio-borrando-la-esencia-del-mercado-puerto' => 'Patrimonio',
        'la-negacion-de-lo-arqueologia-y-antropologia-en-valparaiso' => 'Patrimonio',
        'patio-socrates-rehabilitacion-social-en-el-limite-patrimonial' => 'Patrimonio',
        'el-espejismo-del-patrimonio-millones-en-estudios-mientras-la-memoria-portena-se-oxida' => 'Patrimonio',
        'una-escuela-sin-escuela' => 'Patrimonio',
        'rescatar-la-electromovilidad-pionera-de-valparaiso' => 'Transporte',
        'la-problematica-de-los-ascensores-de-valparaiso-y-su-fallido-sistema-de-mantencion' => 'Ascensores',
        'el-mar-no-esta-fallando-hacia-una-gestion-etica-de-los-espacios-publicos' => 'Espacio público',
        'como-evaluar-lo-que-ya-no-puede-volver-atras-la-constante-perdida-de-legibilidad-en-el-patrimonio-de-valparaiso' => 'Patrimonio',
    ];

    /** Nombre tal como está guardado (comienzo) => [nombre, oficio] */
    private const AUTORES = [
        'Pedro Pino Rocco.' => ['Pedro Pino Rocco', 'Licenciado en Arqueología de la Universidad de Chile, vecino de Playa Ancha'],
        'Josefa Orrego Álvarez Arquitecta' => ['Josefa Orrego Álvarez', 'Arquitecta y encargada de la línea de Patrimonio Cultural del Patio Sócrates'],
        'Catalina Brión Cea —' => ['Catalina Brión Cea', 'Historia'],
        'Melissa Tassara Guerrero —' => ['Melissa Tassara Guerrero', 'Taller de Vida Democrática'],
        'Myrén Uriarte Pagliettini —' => ['Myrén Uriarte Pagliettini', 'Patrimonio'],
        'Matías Campos Fernández (' => ['Matías Campos Fernández', 'Militante de la juventud RN, vecino de Valparaíso'],
        'Alberto Moya Salinas -' => ['Alberto Moya Salinas', 'Técnico en Restauración de Bienes Patrimoniales y herrero de oficio'],
    ];

    /** Títulos con un error evidente: [guardado, corregido]. El enlace (slug) no cambia. */
    private const TITULOS = [
        ['Una imagen dice más que mil palabras Maritza Villa', 'Una imagen dice más que mil palabras'],
        ['Una mirada desde el barrio a la faltade nuestros ascensores.', 'Una mirada desde el barrio a la falta de nuestros ascensores.'],
    ];

    private int $cambios = 0;

    public function handle(): int
    {
        $simular = (bool) $this->option('simular');

        DB::beginTransaction();

        $temas = $this->temas();
        $this->revistas($temas);
        $this->miniEspecial($temas);
        $this->cable($temas);
        $this->titulos();

        $simular ? DB::rollBack() : DB::commit();

        $this->newLine();
        $this->info($simular
            ? "Simulación: {$this->cambios} cambios pendientes, no se guardó nada."
            : "Listo: {$this->cambios} cambios guardados.");

        return self::SUCCESS;
    }

    private function temas(): array
    {
        $ids = [];
        $orden = 1;

        foreach (self::TEMAS as $nombre => $descripcion) {
            $tema = Tema::firstOrCreate(['slug' => Str::slug($nombre)], compact('nombre', 'descripcion') + ['orden' => $orden]);
            $orden++;
            $ids[$nombre] = $tema->id;

            if ($tema->wasRecentlyCreated) {
                $this->anotar("Tema nuevo: {$nombre}");
            }
        }

        return $ids;
    }

    private function revistas(array $temas): void
    {
        foreach (self::REVISTAS as $slug => [$numero, $edicion, $pdf, $tema]) {
            $revista = Revista::where('slug', $slug)->first();
            if (! $revista) {
                $this->warn("No encontré la revista «{$slug}»: complétala en el panel.");

                continue;
            }

            if ($pdf && ! Storage::disk('public')->exists("Ediciones/{$pdf}")) {
                $this->warn("Falta el archivo Ediciones/{$pdf}: «{$revista->titulo}» queda sin PDF.");
                $pdf = null;
            }

            $this->rellenar($revista, ['numero' => $numero, 'edicion' => $edicion, 'pdf' => $pdf, 'tema_id' => $temas[$tema]]);

            // El primer número (mayo de 2025) quedó con la fecha en que se cargó al sitio
            if ($numero === 1 && $revista->fecha_publicacion?->toDateString() === '2025-08-01') {
                $revista->update(['fecha_publicacion' => '2025-05-31']);
                $this->anotar("«{$revista->titulo}»: fecha 2025-08-01 → 2025-05-31");
            }
        }
    }

    /** El especial de la Plaza O'Higgins solo existía como enlace suelto en Cable a Tierra */
    private function miniEspecial(array $temas): void
    {
        $slug = 'mini-especial-plaza-ohiggins-que-paso-con-el-pasto';

        if (Revista::where('slug', $slug)->exists()) {
            return;
        }
        if (! Storage::disk('public')->exists('Ediciones/Plaza_Ohiggins.pdf')) {
            $this->warn('Falta Ediciones/Plaza_Ohiggins.pdf: no se crea el mini especial.');

            return;
        }

        Revista::create([
            'titulo' => 'Mini especial - Plaza O\'Higgins: ¿qué pasó con el pasto?',
            'slug' => $slug,
            'edicion' => 'Diciembre 2025',
            'fecha_publicacion' => '2025-12-22',
            'portada' => Storage::disk('public')->exists('Ediciones/MiniEspecial.jpeg') ? 'Ediciones/MiniEspecial.jpeg' : null,
            'pdf' => 'Plaza_Ohiggins.pdf',
            'publicada' => true,
            'tema_id' => $temas['Espacio público'],
        ]);
        $this->anotar("Revista nueva: mini especial Plaza O'Higgins");
    }

    private function cable(array $temas): void
    {
        foreach (self::CABLE as $slug => $tema) {
            $columna = CableATierra::where('slug', $slug)->first();
            if (! $columna) {
                $this->warn("No encontré en Cable a Tierra «{$slug}»: elige su tema en el panel.");

                continue;
            }
            $this->rellenar($columna, ['tema_id' => $temas[$tema]]);
        }

        foreach (CableATierra::whereNotNull('autores')->get() as $columna) {
            $autores = array_map(function (array $autor) {
                foreach (self::AUTORES as $comienzo => [$nombre, $oficio]) {
                    if (empty($autor['oficio']) && str_starts_with($autor['nombre'], $comienzo)) {
                        return ['nombre' => $nombre, 'oficio' => $oficio] + $autor;
                    }
                }

                return $autor;
            }, $columna->autores);

            if ($autores !== $columna->autores) {
                $nombres = array_column($autores, 'nombre');
                $columna->update([
                    'autores' => $autores,
                    'autor' => collect($nombres)->join(', ', ' y '),
                ]);
                $this->anotar("«{$columna->titulo}»: firma " . implode(', ', $nombres));
            }
        }
    }

    private function titulos(): void
    {
        foreach (self::TITULOS as [$antes, $despues]) {
            if (Articulo::where('titulo', $antes)->update(['titulo' => $despues])) {
                $this->anotar("Título corregido: «{$despues}»");
            }
        }
    }

    /** Guarda solo los campos que están vacíos */
    private function rellenar(Revista|CableATierra $modelo, array $datos): void
    {
        $nuevos = array_filter($datos, fn ($valor, $campo) => $valor !== null && $modelo->{$campo} === null, ARRAY_FILTER_USE_BOTH);

        if ($nuevos) {
            $modelo->update($nuevos);
            $this->anotar("«{$modelo->titulo}»: " . collect($nuevos)->map(fn ($v, $c) => "{$c}={$v}")->join(', '));
        }
    }

    private function anotar(string $texto): void
    {
        $this->cambios++;
        $this->line("  {$texto}");
    }
}
