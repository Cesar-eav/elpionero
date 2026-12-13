<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\EsColumna;
use App\Support\Autores;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LakM\Commenter\Concerns\Commentable;
use LakM\Commenter\Contracts\CommentableContract;

/** Las notas de El Pionero entre un número y otro. Las columnas sueltas de otras personas son Articulo sin revista */
class CableATierra extends Model implements CommentableContract
{
    use HasFactory;
    use Commentable;
    use EsColumna;
    private $guestMode = true;

    protected $table = 'cable_a_tierra';

    protected $fillable = [
        'titulo',
        'slug',
        'autor',
        'autores',
        'resumen',
        'contenido',
        'imagen',
        'imagen_desktop',
        'video_youtube',
        'fecha_publicacion',
        'publicado',
        'tema_id',
    ];

    protected $casts = [
        'fecha_publicacion' => 'date:Y-m-d',
        'publicado' => 'boolean',
        'autores' => 'array',
    ];

    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where('publicado', true);
    }

    public function enlace(): string
    {
        return url('cable-a-tierra/' . $this->slug);
    }

    public function fecha(): ?Carbon
    {
        return $this->fecha_publicacion ?? $this->created_at;
    }

    /** Sin autores, firma El Pionero (`casa`: no es una persona, no cuenta entre quienes escriben) */
    public function firmas(): array
    {
        $autores = $this->autores ?: ($this->autor ? [['nombre' => $this->autor]] : []);

        return $autores
            ? array_map(fn ($a) => Autores::firma($a), $autores)
            : [['nombre' => 'El Pionero de Valparaíso', 'oficio' => null, 'foto' => null, 'enlace' => null, 'casa' => true]];
    }

    public function rotulo(): string
    {
        return 'Cable a Tierra';
    }
}
