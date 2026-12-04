<?php

namespace App\Actions\Evaluacion;

use App\Catalogos\Normas16PfChileFormaA;
use App\Models\DimensionEvaluada;
use App\Models\Pregunta;
use App\Models\ResultadoDimension;
use App\Models\ResultadoPrueba;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CalificarDimensiones16Pf
{
    public const MOTIVO_INVALIDO_ANTERIOR = 'METODO_ANTERIOR_SIN_NORMA_CHILENA';

    /**
     * @param  Collection<int, Pregunta>  $preguntas
     */
    public function aplicar(
        ResultadoPrueba $resultado,
        int $intentoId,
        Collection $preguntas,
        bool $bateriaCompleta,
        bool $usarNormasFormaA = true,
    ): void {
        $mapaFactor = DimensionEvaluada::query()
            ->where('tipo', 'PERSONALIDAD')
            ->whereNotNull('factor')
            ->pluck('factor', 'id');

        $respuestasIntento = DB::table('talento.respuesta_intento as r')
            ->join('talento.opcion_pregunta as o', 'r.opcion_id', '=', 'o.id')
            ->where('r.intento_id', $intentoId)
            ->select('r.pregunta_id', 'o.puntaje')
            ->get()
            ->keyBy('pregunta_id');

        $dimensionesIds = $preguntas->pluck('dimension_id')->filter()->unique();

        foreach ($dimensionesIds as $dimId) {
            $factor = $mapaFactor[$dimId] ?? null;
            $preguntasDim = $preguntas->where('dimension_id', $dimId);
            $puntosObtenidosDim = 0.0;
            $tieneRespuesta = false;

            foreach ($preguntasDim as $pDim) {
                if ($respuestasIntento->has($pDim->id)) {
                    $puntosObtenidosDim += (float) $respuestasIntento->get($pDim->id)->puntaje;
                    $tieneRespuesta = true;
                }
            }

            if (! $tieneRespuesta) {
                ResultadoDimension::query()
                    ->where('resultado_prueba_id', $resultado->id)
                    ->where('dimension_id', $dimId)
                    ->delete();

                continue;
            }

            if (! $bateriaCompleta && $factor === null) {
                ResultadoDimension::query()
                    ->where('resultado_prueba_id', $resultado->id)
                    ->where('dimension_id', $dimId)
                    ->delete();

                continue;
            }

            $bruto = round($puntosObtenidosDim, 2);
            if ($usarNormasFormaA && $factor !== null) {
                $decatipo = Normas16PfChileFormaA::estenDesdeBruto($factor, $bruto);
            } elseif ($bateriaCompleta) {
                $puntosMaximosDim = 0.0;
                foreach ($preguntasDim as $pDim) {
                    if ($respuestasIntento->has($pDim->id)) {
                        $puntosMaximosDim += (float) ($pDim->opciones->max('puntaje') ?? 2.0);
                    }
                }
                $ratio = $puntosMaximosDim > 0 ? $puntosObtenidosDim / $puntosMaximosDim : 0.5;
                $decatipo = round(1.0 + ($ratio * 9.0), 2);
            } else {
                ResultadoDimension::query()
                    ->where('resultado_prueba_id', $resultado->id)
                    ->where('dimension_id', $dimId)
                    ->delete();

                continue;
            }

            if ($decatipo === null) {
                continue;
            }

            $decatipo = max(1.0, min(10.0, (float) $decatipo));

            ResultadoDimension::updateOrCreate(
                [
                    'resultado_prueba_id' => $resultado->id,
                    'dimension_id' => $dimId,
                ],
                [
                    'valor' => $decatipo,
                    'puntuacion_bruta' => $bruto,
                ]
            );
        }
    }

    public function recalcularResultado(ResultadoPrueba $resultado): bool
    {
        if ($resultado->intento_id === null) {
            return false;
        }

        $resultado->loadMissing('procesoPrueba.prueba');
        $codigo = $resultado->procesoPrueba?->prueba?->codigo;
        if (! in_array($codigo, ['16PF_FORMA_A', '16PF_FORMA_B'], true)) {
            return false;
        }

        $pruebaId = $resultado->procesoPrueba->prueba_id;
        $limite = (int) ($resultado->procesoPrueba->prueba->limite_preguntas ?? 187);
        $respondidas = DB::table('talento.respuesta_intento')
            ->where('intento_id', $resultado->intento_id)
            ->whereNotNull('opcion_id')
            ->count();
        $bateriaCompleta = $respondidas >= $limite;

        $preguntas = Pregunta::query()
            ->where('prueba_id', $pruebaId)
            ->with('opciones')
            ->get();

        $this->aplicar($resultado, (int) $resultado->intento_id, $preguntas, $bateriaCompleta, true);

        $resultado->forceFill([
            'valido_psicometrico' => $bateriaCompleta,
            'motivo_invalidez_psicometrica' => $bateriaCompleta ? null : 'BATERIA_INCOMPLETA',
        ])->save();

        return $bateriaCompleta;
    }
}