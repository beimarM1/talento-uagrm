<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('resultado_dimension')]
#[Fillable(['resultado_prueba_id', 'dimension_id', 'valor', 'puntuacion_bruta'])]
class ResultadoDimension extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'resultado_prueba_id';

    /**
     * La fila se identifica por resultado y dimensión. Sin la dimensión,
     * un guardado reescribe todos los factores del mismo resultado.
     */
    protected function setKeysForSaveQuery($query)
    {
        return $query
            ->where('resultado_prueba_id', $this->getAttribute('resultado_prueba_id'))
            ->where('dimension_id', $this->getAttribute('dimension_id'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'puntuacion_bruta' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ResultadoPrueba, $this>
     */
    public function resultadoPrueba(): BelongsTo
    {
        return $this->belongsTo(ResultadoPrueba::class, 'resultado_prueba_id');
    }

    /**
     * @return BelongsTo<DimensionEvaluada, $this>
     */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(DimensionEvaluada::class, 'dimension_id');
    }
}
