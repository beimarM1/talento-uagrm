<?php

namespace App\Support;

use App\Catalogos\LibrosPrueba;
use App\Enums\FamiliaPrueba;
use App\Enums\ModoAsignacion;
use App\Enums\TipoPrueba;
use App\Enums\UmbralOrigen;
use App\Models\ConfiguracionFamilia;
use App\Models\Prueba;

/**
 * Cuántos módulos de cada familia lleva un postulante y cómo se arman en la convocatoria.
 */
final class CuposBateria
{
    /**
     * 0 = todos los libros activos con preguntas en el banco de la familia.
     */
    public static function librosPorPostulante(FamiliaPrueba $familia): int
    {
        $valor = ConfiguracionFamilia::query()
            ->where('familia', $familia)
            ->value('libros_por_postulante');

        return max(0, min(20, (int) ($valor ?? 1)));
    }

    public static function cuposObjetivo(FamiliaPrueba $familia): int
    {
        $config = self::librosPorPostulante($familia);
        if ($config === 0) {
            $activos = Prueba::query()
                ->where('familia', $familia)
                ->where('activa', true)
                ->where('tipo', TipoPrueba::Test)
                ->whereHas('preguntas')
                ->count();

            return max(1, $activos);
        }

        return max(1, $config);
    }

    /**
     * Filas de prueba para la etapa psicológica al crear un proceso.
     *
     * @return list<array{codigo: string, peso: float, umbral_origen: UmbralOrigen, modo: ModoAsignacion, tiempo: int|null}>
     */
    public static function filasEvaluacionPsicologica(?string $codigoAnclaEspecifica = null): array
    {
        $filas = [];

        foreach (LibrosPrueba::cuposRotativos() as $cupo) {
            $prueba = Prueba::query()->where('codigo', $cupo['codigo'])->first();
            if ($prueba === null || $prueba->familia === null) {
                continue;
            }

            $repetir = self::cuposObjetivo($prueba->familia);
            for ($i = 0; $i < $repetir; $i++) {
                $filas[] = [
                    'codigo' => $cupo['codigo'],
                    'peso' => (float) $cupo['peso'],
                    'umbral_origen' => UmbralOrigen::Fijo,
                    'modo' => ModoAsignacion::Alterna,
                    'tiempo' => $prueba->tiempo_limite_seg,
                ];
            }
        }

        $codigoAncla = $codigoAnclaEspecifica;
        if ($codigoAncla === null) {
            return $filas;
        }

        $ancla = Prueba::query()->where('codigo', $codigoAncla)->first();
        if ($ancla === null) {
            return $filas;
        }

        $repetirEsp = self::cuposObjetivo(FamiliaPrueba::HabilidadEspecifica);
        for ($i = 0; $i < $repetirEsp; $i++) {
            $filas[] = [
                'codigo' => $codigoAncla,
                'peso' => 5.0,
                'umbral_origen' => UmbralOrigen::Fijo,
                'modo' => ModoAsignacion::Fija,
                'tiempo' => $ancla->tiempo_limite_seg,
            ];
        }

        return $filas;
    }
}