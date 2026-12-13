<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use App\Support\Texto;
use Illuminate\Support\Str;



class Revista extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero',
        'edicion',
        'titulo',
        'slug',
        'fecha_publicacion',
        'descripcion',
        'portada',
        'pdf',
        'publicada',
        'cierre_columnas',
        'tema_id',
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

    public function tema(): BelongsTo
    {
        return $this->belongsTo(Tema::class);
    }

    public function editorial(): HasOne
    {
        return $this->hasOne(Editorial::class);
    }

    public function enlace(): string
    {
        return url('revista/' . $this->slug);
    }

    /** «Diciembre 2025»: el mes que dice la portada, o el de la fecha si no se indicó */
    public function nombreEdicion(): string
    {
        return $this->edicion ?: Str::ucfirst(Texto::fecha($this->fecha_publicacion, 'MMMM YYYY'));
    }

    /** «Nº 9 · Abril 2026», o «Especial · Enero 2026» si no tiene número */
    public function etiqueta(): string
    {
        return ($this->numero ? "Nº {$this->numero}" : 'Especial') . ' · ' . $this->nombreEdicion();
    }

    /** Para las listas desplegables del panel: id => «Nº 9 · Abril 2026 — Título», la más nueva primero */
    public static function opciones(): array
    {
        return static::latest('fecha_publicacion')->latest('id')->get()
            ->mapWithKeys(fn (self $r) => [$r->id => "{$r->etiqueta()} — {$r->titulo}"])
            ->all();
    }

    /** Enlace que cuenta la visita o la descarga (PdfTrackingController) */
    public function enlacePdf(string $accion = 'view'): ?string
    {
        return $this->pdf ? route('pdf.track', ['pdfName' => $this->pdf, 'action' => $accion]) : null;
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
