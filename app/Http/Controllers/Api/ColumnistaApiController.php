<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Columnista;
use App\Support\Columnistas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ColumnistaApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Columnista::with('user:id,email,email_verified_at');

        // Filtros opcionales
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Paginación
        $perPage = $request->get('per_page', 15);
        $columnistas = $query->latest()->paginate($perPage);
        $columnistas->getCollection()->each(fn (Columnista $c) => $c->setAttribute('estado_cuenta', Columnistas::estadoCuenta($c)));

        return response()->json($columnistas);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'foto' => 'nullable|image|max:2048',
            'foto_existente' => 'nullable|string',
            'bio' => 'nullable|string',
            'participa_proximo_numero' => 'boolean',
        ]);

        $columnista = new Columnista($validated);

        // Si se envía una imagen existente, usar esa ruta
        if ($request->has('foto_existente') && $request->foto_existente) {
            $columnista->foto = $request->foto_existente;
        }
        // Si se sube un archivo nuevo, guardarlo
        elseif ($request->hasFile('foto')) {
            $columnista->foto = $request->file('foto')->store('columnistas', 'public');
        }

        $columnista->save();

        return response()->json([
            'message' => 'Columnista creado exitosamente',
            'data' => $columnista
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Columnista $columnista)
    {
        return response()->json($columnista);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Columnista $columnista)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'foto' => 'nullable|image|max:2048',
            'foto_existente' => 'nullable|string',
            'bio' => 'nullable|string',
            'participa_proximo_numero' => 'boolean',
        ]);

        $columnista->fill($validated);

        // Si se envía una imagen existente, usar esa ruta
        if ($request->has('foto_existente') && $request->foto_existente) {
            $columnista->foto = $request->foto_existente;
        }
        // Si se sube un archivo nuevo, guardarlo
        elseif ($request->hasFile('foto')) {
            if ($columnista->foto) {
                Storage::disk('public')->delete($columnista->foto);
            }
            $columnista->foto = $request->file('foto')->store('columnistas', 'public');
        }

        $columnista->save();

        return response()->json([
            'message' => 'Columnista actualizado exitosamente',
            'data' => $columnista
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Columnista $columnista)
    {
        // Eliminar la foto si existe
        if ($columnista->foto) {
            Storage::disk('public')->delete($columnista->foto);
        }

        $columnista->delete();

        return response()->json([
            'message' => 'Columnista eliminado exitosamente'
        ]);
    }

    /**
     * List available images in columnistas directories
     */
    public function getAvailableImages()
    {
        $images = [];

        // Buscar en columnistas/
        $columnistasImages = Storage::files('public/columnistas');
        foreach ($columnistasImages as $image) {
            if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $image)) {
                $images[] = str_replace('public/', '', $image);
            }
        }

        // Buscar en columnistas/imagenes_autores/
        $imagenesAutoresImages = Storage::files('public/columnistas/imagenes_autores');
        foreach ($imagenesAutoresImages as $image) {
            if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $image)) {
                $images[] = str_replace('public/', '', $image);
            }
        }

        return response()->json($images);
    }

    /** Crea la cuenta (si no tiene) y le manda por correo el enlace para entrar. También sirve para reenviar. */
    public function invitar(Columnista $columnista)
    {
        Columnistas::invitar($columnista);

        return response()->json(['message' => "Invitación enviada a {$columnista->email}"]);
    }
}
