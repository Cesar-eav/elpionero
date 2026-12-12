<?php

namespace App\Http\Controllers;

use App\Support\Buscador;
use App\Support\Columnas;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BusquedaController extends Controller
{
    public function buscar(Request $request)
    {
        $consulta = Str::limit(trim((string) $request->string('q')), 100, '');
        $tipo = (string) $request->string('tipo');
        $tipo = $tipo === 'cable-a-tierra' ? 'columnas' : $tipo; // enlaces antiguos
        $tipo = isset(Buscador::TIPOS[$tipo]) ? $tipo : null;

        $todos = Buscador::buscar($consulta);

        return view('inicio.busqueda', [
            'consulta' => $consulta,
            'tipo' => $tipo,
            'totales' => $todos->countBy('tipo'),
            'total' => $todos->count(),
            'resultados' => Columnas::paginadas($tipo ? $todos->where('tipo', $tipo)->values() : $todos, 20),
            'temas' => $todos->isEmpty() ? Columnas::porTema(Columnas::todas()) : collect(),
        ]);
    }
}
