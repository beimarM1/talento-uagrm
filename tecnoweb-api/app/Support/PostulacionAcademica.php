<?php

namespace App\Support;

use App\Models\Carrera;
use App\Models\Facultad;
use App\Models\Postulacion;
use App\Models\Proceso;

/**
 * La postulación sigue ligada a una carrera; los libros de habilidad específica
 * se resuelven únicamente por la facultad de esa carrera.
 */
final class PostulacionAcademica
{
    public static function facultad(?Postulacion $postulacion): ?Facultad
    {
        $carrera = self::carrera($postulacion);

        return $carrera?->facultad;
    }

    public static function facultadDesdeProceso(?Proceso $proceso): ?Facultad
    {
        if ($proceso === null) {
            return null;
        }

        $proceso->loadMissing(['convocatoria.carrera.facultad', 'solicitud.carrera.facultad']);
        $carrera = $proceso->convocatoria?->carrera ?? $proceso->solicitud?->carrera;

        return $carrera instanceof Carrera ? $carrera->facultad : null;
    }

    public static function carrera(?Postulacion $postulacion): ?Carrera
    {
        if ($postulacion === null) {
            return null;
        }

        $postulacion->loadMissing(['proceso.convocatoria.carrera', 'proceso.solicitud.carrera']);

        return $postulacion->proceso?->convocatoria?->carrera
            ?? $postulacion->proceso?->solicitud?->carrera;
    }
}