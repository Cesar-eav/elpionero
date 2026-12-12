<?php

namespace App\Http\Controllers;

use App\Models\Revista;
use Illuminate\Support\Facades\Log;

use Illuminate\Http\Request;
use Illuminate\Support\Str; // Para generar slugs

class RevistaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $revistas = Revista::latest()->paginate(10); // Obtener las últimas revistas paginadas
        return view('revistas.index', compact('revistas')); // Crear vista 'revistas/index.blade.php'
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('revistas.create'); // Crear vista 'revistas/create.blade.php'
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'titulo' => 'required|string|max:255|unique:revistas',
            'fecha_publicacion' => 'nullable|date',
            'descripcion' => 'nullable|string',
        ]);

        $revista = Revista::create([
            'titulo' => $request->titulo,
            'slug' => Str::slug($request->titulo),
            'fecha_publicacion' => $request->fecha_publicacion,
            'descripcion' => $request->descripcion,
            // Este formulario antiguo no maneja convocatorias: la revista se publica al crearla
            'publicada' => true,
        ]);

        return redirect()->route('revistas.show', $revista)->with('success', 'Revista creada exitosamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Revista $revista)
    {
        return view('revistas.show', compact('revista')); // Crear vista 'revistas/show.blade.php'
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Revista $revista)
    {
        return view('revistas.edit', compact('revista')); // Crear vista 'revistas/edit.blade.php'
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Revista $revista)
    {
        $request->validate([
            'titulo' => 'required|string|max:255|unique:revistas,titulo,' . $revista->id,
            'fecha_publicacion' => 'nullable|date',
            'descripcion' => 'nullable|string',
        ]);

        $revista->update([
            'titulo' => $request->titulo,
            'slug' => Str::slug($request->titulo),
            'fecha_publicacion' => $request->fecha_publicacion,
            'descripcion' => $request->descripcion,
        ]);

        return redirect()->route('revistas.show', $revista)->with('success', 'Revista actualizada exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Revista $revista)
    {
        $revista->delete();
        return redirect()->route('revistas.index')->with('success', 'Revista eliminada exitosamente.');
    }

    /** Enlace antiguo: antes se armaba un PDF al vuelo; hoy lleva al PDF impreso, o a la página del número */
    public function generarPDF(Revista $revista)
    {
        abort_unless($revista->publicada || auth()->user()?->esAdmin(), 404);

        return redirect()->to($revista->enlacePdf('download') ?? $revista->enlace());
    }
}
