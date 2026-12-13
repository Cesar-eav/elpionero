<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Denuncia extends Model
{
    protected $fillable = [
        'titulo',
        'slug',
        'nombre',
        'descripcion',
        'ubicacion',
        'imagen1',
        'imagen2',
        'imagen3',
        'imagen4',
        'estado',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Denuncia $d) {
            $d->slug = static::generarSlug($d->titulo);
        });
    }

    /** Fotos que trae, en orden */
    public function fotos(): array
    {
        return array_values(array_filter([$this->imagen1, $this->imagen2, $this->imagen3, $this->imagen4]));
    }

    public static function generarSlug(string $titulo): string
    {
        $base = Str::slug($titulo);
        $slug = $base;
        $i = 1;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getRouteKey(): mixed
    {
        return $this->slug ?: 'denuncia-' . $this->id;
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        // Las rutas que piden un campo ({denuncia:id}, en el panel) no pasan por el slug
        if ($field) {
            return static::where($field, $value)->first();
        }

        // Las antiguas sin slug se enlazan como «denuncia-{id}»
        return static::where('slug', $value)->first()
            ?? (preg_match('/^(?:denuncia-)?(\d+)$/', $value, $m) ? static::find($m[1]) : null);
    }
}
