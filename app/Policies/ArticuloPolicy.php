<?php

namespace App\Policies;

use App\Models\Articulo;
use App\Models\User;

/** Área /escribir: cada columnista ve y toca solo sus propias columnas */
class ArticuloPolicy
{
    public function view(User $user, Articulo $articulo): bool
    {
        return $this->esSuya($user, $articulo);
    }

    /** Editar o enviar: solo mientras está en borrador o devuelta con comentarios */
    public function update(User $user, Articulo $articulo): bool
    {
        return $this->esSuya($user, $articulo) && $articulo->esEditablePorAutor();
    }

    public function delete(User $user, Articulo $articulo): bool
    {
        return $this->esSuya($user, $articulo) && $articulo->estado === Articulo::BORRADOR;
    }

    private function esSuya(User $user, Articulo $articulo): bool
    {
        return $user->columnista && $articulo->columnista_id === $user->columnista->id;
    }
}
