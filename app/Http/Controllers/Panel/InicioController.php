<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\CableATierra;
use App\Models\Columnista;
use App\Models\Denuncia;
use App\Models\Editorial;
use App\Models\Entrevista;
use App\Models\Noticia;
use App\Models\PdfTracking;
use App\Models\Revista;
use App\Models\SolicitudColumnista;
use App\Support\Panel;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Inicio del panel: lo que espera respuesta, cuánto hay de cada cosa y el uso de los PDF */
class InicioController extends Controller
{
    private const MESES = 12;

    public function __invoke(): View
    {
        return view('panel.inicio', [
            'pendientes' => $this->pendientes(),
            'totales' => $this->totales(),
            'pdf' => $this->pdf(),
        ]);
    }

    private function pendientes(): array
    {
        return array_filter([
            ['texto' => 'Columnas por revisar', 'total' => Articulo::where('estado', Articulo::ENVIADA)->count(), 'enlace' => Panel::enlace('columnas', ['estado' => Articulo::ENVIADA])],
            ['texto' => 'Personas que quieren escribir', 'total' => SolicitudColumnista::where('estado', 'pendiente')->count(), 'enlace' => Panel::enlace('solicitudes')],
            ['texto' => 'Denuncias por aprobar', 'total' => Denuncia::where('estado', 'pendiente')->count(), 'enlace' => Panel::enlace('denuncias')],
        ], fn (array $p) => $p['total'] > 0);
    }

    private function totales(): array
    {
        return [
            // Sin los borradores: son de cada columnista y tampoco salen en el listado
            ['texto' => 'Columnas', 'total' => Articulo::where('estado', '!=', Articulo::BORRADOR)->count(), 'enlace' => Panel::enlace('columnas')],
            ['texto' => 'Revistas', 'total' => Revista::count(), 'enlace' => Panel::enlace('revistas')],
            ['texto' => 'Cable a Tierra', 'total' => CableATierra::count(), 'enlace' => Panel::enlace('cable-a-tierra')],
            ['texto' => 'Editoriales', 'total' => Editorial::count(), 'enlace' => Panel::enlace('editoriales')],
            ['texto' => 'Entrevistas', 'total' => Entrevista::count(), 'enlace' => Panel::enlace('entrevistas')],
            ['texto' => 'Noticias', 'total' => Noticia::count(), 'enlace' => Panel::enlace('noticias')],
            ['texto' => 'Columnistas', 'total' => Columnista::count(), 'enlace' => Panel::enlace('columnistas')],
        ];
    }

    private function pdf(): array
    {
        $porPdf = PdfTracking::selectRaw('pdf_name as grupo, action, COUNT(*) as cantidad')
            ->groupBy('pdf_name', 'action')->toBase()->get();

        // La base agrupa por día y PHP por mes: DATE_FORMAT no existe en SQLite, que es la de los tests
        $porMes = PdfTracking::selectRaw('DATE(created_at) as dia, action, COUNT(*) as cantidad')
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(self::MESES - 1))
            ->groupBy('dia', 'action')->toBase()->get()
            ->each(fn ($fila) => $fila->grupo = substr($fila->dia, 0, 7));

        return [
            'descargas' => (int) $porPdf->where('action', 'download')->sum('cantidad'),
            'vistas' => (int) $porPdf->where('action', 'view')->sum('cantidad'),
            'por_pdf' => $this->contar($porPdf)->sortByDesc(fn (array $c) => $c['descargas'] + $c['vistas']),
            'por_mes' => $this->contar($porMes)->sortKeysDesc(),
            'recientes' => PdfTracking::latest()->latest('id')->limit(10)->get(),
        ];
    }

    /** grupo => [descargas, vistas] */
    private function contar(Collection $filas): Collection
    {
        return $filas->groupBy('grupo')->map(fn (Collection $g) => [
            'descargas' => (int) $g->where('action', 'download')->sum('cantidad'),
            'vistas' => (int) $g->where('action', 'view')->sum('cantidad'),
        ]);
    }
}
