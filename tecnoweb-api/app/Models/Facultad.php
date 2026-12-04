<?php

namespace App\Models;

use Database\Factories\FacultadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('facultad')]
#[Fillable(['nombre', 'sigla', 'ppa_minimo', 'activa'])]
class Facultad extends Model
{
    /** @use HasFactory<FacultadFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ppa_minimo' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Carrera, $this>
     */
    public function carreras(): HasMany
    {
        return $this->hasMany(Carrera::class);
    }

    /**
     * Libros de habilidad específica vinculados a esta facultad.
     *
     * @return BelongsToMany<Prueba, $this>
     */
    public function librosHabilidadEspecifica(): BelongsToMany
    {
        return $this->belongsToMany(Prueba::class, 'prueba_facultad', 'facultad_id', 'prueba_id')->withTimestamps();
    }

    /**
     * @param  Builder<Facultad>  $query
     */
    #[Scope]
    protected function activas(Builder $query): void
    {
        $query->where('activa', true);
    }
}