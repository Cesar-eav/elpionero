<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LakM\Commenter\Concerns\Commentable;
use LakM\Commenter\Contracts\CommentableContract;

class Entrevista extends Model implements CommentableContract
{
    use HasFactory;
    use Commentable;
    private $guestMode = true;

    protected $fillable = [
        'titulo',
        'slug',
        'entrevistado',
        'cargo',
        'ideas_clave',
        'contenido',
        'imagen',
        'imagen_desktop',
        'fecha_publicacion'
    ];

    protected $casts = [
        'fecha_publicacion' => 'date:Y-m-d',
        'ideas_clave' => 'array', // hasta tres frases; null = sin recuadro
    ];

    public function enlace(): string
    {
        return url('entrevista/' . $this->slug);
    }

    public function foto(): ?string
    {
        return $this->imagen_desktop ?: $this->imagen;
    }
}
