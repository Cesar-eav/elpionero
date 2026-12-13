<?php

namespace Tests\Feature;

use App\Models\Articulo;
use App\Models\Columnista;
use App\Models\Revista;
use App\Models\User;
use Illuminate\Support\Str;

/** Ayudas para los tests de columnistas */
trait CreaColumnas
{
    protected function columnistaConCuenta(array $datos = []): User
    {
        $user = User::factory()->create(['rol' => 'columnista']);
        $columnista = Columnista::create($datos + ['nombre' => $user->name, 'email' => $user->email]);
        $columnista->user()->associate($user)->save();

        return $user->fresh();
    }

    protected function revista(array $datos = []): Revista
    {
        $titulo = $datos['titulo'] ?? 'Revista ' . Str::random(6);

        return Revista::create($datos + [
            'titulo' => $titulo,
            'slug' => Str::slug($titulo),
            'fecha_publicacion' => now()->toDateString(),
            'descripcion' => 'El tema del número',
            'publicada' => true,
        ]);
    }

    protected function columna(Columnista $columnista, array $datos = []): Articulo
    {
        $titulo = $datos['titulo'] ?? 'Columna ' . Str::random(6);
        $articulo = new Articulo([
            'titulo' => $titulo,
            'slug' => Str::slug($titulo),
            'contenido' => $datos['contenido'] ?? '<p>Texto de la columna</p>',
            'imagen' => $datos['imagen'] ?? null,
            'columnista_id' => $columnista->id,
            'revista_id' => $datos['revista_id'] ?? null,
        ]);
        $articulo->estado = $datos['estado'] ?? Articulo::BORRADOR;
        $articulo->save();

        return $articulo;
    }
}
