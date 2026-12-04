<?php

namespace App\Catalogos;

/** Dimensiones medidas por TMMS_24 y TEST_HABILIDADES_BLANDAS (forma B). */
final class DimensionesInteligenciaEmocional
{
    /** @var list<string> */
    public const CODIGOS = [
        'ATENCION_EMOCIONAL',
        'CLARIDAD_EMOCIONAL',
        'REPARACION_EMOCIONAL',
    ];

    public const TOTAL_ITEMS = 24;
}