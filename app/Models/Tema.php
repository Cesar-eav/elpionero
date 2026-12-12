<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Frente de la ciudad del que tratan las columnas (ascensores, patrimonio, transporte…) */
class Tema extends Model
{
    protected $table = 'temas';

    protected $fillable = ['nombre', 'slug', 'descripcion', 'orden'];

    public function revistas(): HasMany
    {
        return $this->hasMany(Revista::class);
    }

    public function enlace(): string
    {
        return url('tema/' . $this->slug);
    }
}
