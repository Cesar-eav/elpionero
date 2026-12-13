<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\EsColumna;
use App\Support\Slug;
use Illuminate\Support\Carbon;
use LakM\Commenter\Concerns\Commentable;
use LakM\Commenter\Contracts\CommentableContract;

/**
 * Columna. Ciclo: borrador → enviada → aprobada | devuelta (vuelve a editarse y reenviarse).
 * Una columna sin revista es de tema libre: se publica al aprobarse. Una de revista se ve
 * cuando además la revista está publicada.
 */
class Articulo extends Model implements CommentableContract
{
    use HasFactory;
    use Commentable;
    use EsColumna;
    private $guestMode = true;

    public const BORRADOR = 'borrador';
    public const ENVIADA = 'enviada';
    public const APROBADA = 'aprobada';
    public const DEVUELTA = 'devuelta';
    public const ESTADOS = [self::BORRADOR, self::ENVIADA, self::APROBADA, self::DEVUELTA];

    protected $fillable = [
        'revista_id',
        'titulo',
        'slug',
        'resumen',
        'contenido',
        'imagen',
        'imagen_desktop',
        'video_youtube',
        'columnista_id',
        'tema_id',
    ];

    protected $casts = [
        'enviada_at' => 'datetime',
        'aprobada_at' => 'datetime',
    ];

    /**
     * Get the revista that owns the Articulo
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function revista(): BelongsTo
    {
        return $this->belongsTo(Revista::class);
    }

    public function columnista()
    {
        return $this->belongsTo(Columnista::class);
    }

    /** Quienes firman además de `columnista`, en orden */
    public function coautores(): BelongsToMany
    {
        return $this->belongsToMany(Columnista::class, 'articulo_coautor')->orderByPivot('orden');
    }

    /** Las que firma alguien, también junto a otras personas */
    public function scopeFirmadasPor(Builder $query, int $columnistaId): Builder
    {
        return $query->where(fn ($q) => $q->where('articulos.columnista_id', $columnistaId)
            ->orWhereHas('coautores', fn ($c) => $c->whereKey($columnistaId)));
    }

    public function enlace(): string
    {
        return url('articulo/' . $this->slug);
    }

    /** La de su número; si es de tema libre, cuando se aprobó */
    public function fecha(): ?Carbon
    {
        return $this->revista?->fecha_publicacion ?? $this->aprobada_at ?? $this->created_at;
    }

    public function firmas(): array
    {
        return collect([$this->columnista])->concat($this->coautores)->filter()->unique('id')
            ->map(fn ($c) => ['nombre' => $c->nombre, 'oficio' => $c->bio, 'foto' => $c->foto, 'enlace' => $c->enlace()])
            ->values()->all();
    }

    public function rotulo(): string
    {
        return 'Columna';
    }

    public function temaEfectivo(): ?Tema
    {
        return $this->tema ?? $this->revista?->tema;
    }

    /** Lo que se ve en el sitio público */
    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where('articulos.estado', self::APROBADA)
            ->where(fn ($q) => $q->whereNull('articulos.revista_id')
                ->orWhereHas('revista', fn ($r) => $r->where('publicada', true)));
    }

    /** La misma regla de scopePublicadas(), para una columna ya cargada */
    public function estaPublicada(): bool
    {
        return $this->estado === self::APROBADA && (! $this->revista_id || (bool) $this->revista?->publicada);
    }

    public function esEditablePorAutor(): bool
    {
        return in_array($this->estado, [self::BORRADOR, self::DEVUELTA], true);
    }

    /** Qué puede decidir el equipo según el estado (los borradores son solo del autor) */
    public function sePuedeAprobar(): bool
    {
        return in_array($this->estado, [self::ENVIADA, self::DEVUELTA], true);
    }

    public function sePuedeDevolver(): bool
    {
        return in_array($this->estado, [self::ENVIADA, self::APROBADA], true);
    }

    /** Slug único: agrega -2, -3… si ya existe otro con el mismo */
    public static function slugUnico(string $titulo, ?int $ignorarId = null): string
    {
        return Slug::unico(static::class, $titulo, $ignorarId, 'columna');
    }
}
