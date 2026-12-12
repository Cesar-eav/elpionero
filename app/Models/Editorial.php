<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LakM\Commenter\Concerns\Commentable;
use LakM\Commenter\Contracts\CommentableContract;

//
class Editorial extends Model implements CommentableContract
{
    use HasFactory; 
    use Commentable;
    private $guestMode = true;

    protected $fillable = [
        'revista_id',
        'titulo',
        'slug',
        'contenido'
    ];

    /** Las de un número que todavía no se publica no se ven */
    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('revista_id')
            ->orWhereHas('revista', fn ($r) => $r->where('publicada', true)));
    }

    /** La de su número */
    public function fecha(): ?Carbon
    {
        return $this->revista?->fecha_publicacion ?? $this->created_at;
    }

    public function enlace(): string
    {
        return url('editorial/' . $this->slug);
    }

    /**
     * Get the revista that owns the Editorial
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function revista(): BelongsTo
    {
        return $this->belongsTo(Revista::class);
    }
}
