<?php

namespace App\Actions\Evaluacion;

use App\Enums\EstadoEtapa;
use App\Enums\EstadoPostulacion;
use App\Enums\EstadoProceso;
use App\Models\PostulacionEtapa;
use App\Models\Proceso;
use App\Models\Usuario;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjudicarSeleccion
{
    public function __construct(private CalcularRankingSeleccion $calcular) {}

    /**
     * @param  list<int>|null  $postulacionesAdjudicadasIds
     * @return array<string, mixed>
     */
    public function handle(Usuario $evaluador, Proceso $proceso, ?array $postulacionesAdjudicadasIds = null): array
    {
        return Auditoria::comoUsuario($evaluador->id, function () use ($evaluador, $proceso, $postulacionesAdjudicadasIds): array {
            return DB::transaction(function () use ($evaluador, $proceso, $postulacionesAdjudicadasIds): array {
                $proceso = Proceso::query()->lockForUpdate()->findOrFail($proceso->id);
                $postulaciones = $proceso->postulaciones()->lockForUpdate()->with('etapas.procesoEtapa.etapa')->get()->keyBy('id');
                $ranking = $this->calcular->handle($proceso);
                abort_if($ranking['publicado'], 409, 'La selección ya fue publicada.');
                if ($ranking['bloqueo']) {
                    throw ValidationException::withMessages(['proceso' => $ranking['bloqueo']]);
                }

                $candidatos = $ranking['candidatos'];
                $top = $candidatos->where('es_top', true)->pluck('postulacion_id')->all();
                if ($postulacionesAdjudicadasIds !== null && (count($postulacionesAdjudicadasIds) !== count($top) || array_diff($top, $postulacionesAdjudicadasIds))) {
                    throw ValidationException::withMessages(['postulaciones_adjudicadas' => 'La selección debe coincidir con las plazas por orden de mérito.']);
                }

                $ahora = now();
                $proceso->rankings()->delete();
                $filas = [];
                foreach ($candidatos as $fila) {
                    $postulacion = $postulaciones->get($fila['postulacion_id']);
                    $seleccion = $postulacion->etapas->first(fn (PostulacionEtapa $etapa): bool => $etapa->procesoEtapa->activa && $etapa->procesoEtapa->etapa->codigo === 'SELECCION');
                    $seleccion->update([
                        'estado' => $fila['es_top'] ? EstadoEtapa::Aprobada : EstadoEtapa::Reprobada,
                        'finalizada_en' => $ahora,
                    ]);
                    $postulacion->update(['estado' => $fila['es_top'] ? EstadoPostulacion::Aprobada : EstadoPostulacion::NoAprobada]);
                    $filas[] = [
                        'proceso_id' => $proceso->id,
                        'postulacion_id' => $postulacion->id,
                        'posicion' => $fila['posicion'],
                        'puntaje_total' => $fila['puntaje_total'],
                        'es_top' => $fila['es_top'],
                        'desglose' => json_encode($fila['desglose'], JSON_THROW_ON_ERROR),
                        'visible' => true,
                        'publicado_en' => $ahora,
                        'publicado_por' => $evaluador->id,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ];
                }

                foreach (array_chunk($filas, 500) as $lote) {
                    $proceso->rankings()->insert($lote);
                }
                $proceso->update(['estado' => EstadoProceso::Cerrado]);

                return [
                    'proceso_id' => $proceso->id,
                    'publicado_en' => $ahora->toIso8601String(),
                    'publicado_por' => $evaluador->correo,
                    'adjudicados_count' => count($top),
                    'no_adjudicados_count' => $candidatos->count() - count($top),
                    'ranking' => $candidatos->map(fn (array $fila): array => [
                        'posicion' => $fila['posicion'],
                        'postulacion_id' => $fila['postulacion_id'],
                        'codigo' => $fila['codigo_postulacion'],
                        'postulante' => $fila['postulante']['nombre_completo'],
                        'puntaje_total' => $fila['puntaje_total'],
                        'es_top' => $fila['es_top'],
                        'adjudicado' => $fila['es_top'],
                    ]),
                ];
            });
        });
    }
}
