<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;



class Revista extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo',
        'slug',
        'fecha_publicacion',
        'descripcion',
        'portada',
        'publicada',
        'cierre_columnas',
    ];

    protected $casts = [
        'fecha_publicacion' => 'date:Y-m-d',
        'cierre_columnas' => 'date:Y-m-d',
        'publicada' => 'boolean',
    ];

    /**
     * Get all of the articulos for the Revista
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function articulos(): HasMany
    {
        return $this->hasMany(Articulo::class);
    }

    /** Solo columnas visibles en el sitio */
    public function articulosPublicados(): HasMany
    {
        return $this->hasMany(Articulo::class)->where('estado', Articulo::APROBADA);
    }

    /** Columnistas convocados a escribir para este número */
    public function convocados(): BelongsToMany
    {
        return $this->belongsToMany(Columnista::class)->withTimestamps();
    }

    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where('publicada', true);
    }

    /** Sin publicar y con el cierre de columnas aún vigente (o sin cierre) */
    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->where('publicada', false)
            ->where(fn ($q) => $q->whereNull('cierre_columnas')->orWhereDate('cierre_columnas', '>=', now()->toDateString()));
    }
}
