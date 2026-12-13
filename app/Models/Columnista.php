<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Columnista extends Model
{
    protected $table = 'columnistas';

    protected $fillable = [
        'nombre',
        'email',
        'foto',
        'bio',
        'participa_proximo_numero',
    ];

    public function articulos()
    {
        return $this->hasMany(\App\Models\Articulo::class);
    }

    /** Columnas que firma junto a quien figura como `columnista` */
    public function coautorias()
    {
        return $this->belongsToMany(\App\Models\Articulo::class, 'articulo_coautor');
    }

    public function enlace(): string
    {
        return url('columnista/' . $this->id);
    }

    /** Cuenta con la que escribe en /escribir (null si aún no tiene acceso) */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Revistas para las que fue convocado a escribir */
    public function convocatorias()
    {
        return $this->belongsToMany(Revista::class)->withTimestamps();
    }

    /** Convocatorias en las que todavía puede enviar: revista sin publicar y cierre no vencido */
    public function convocatoriasAbiertas()
    {
        return $this->convocatorias()->abiertas();
    }
}
