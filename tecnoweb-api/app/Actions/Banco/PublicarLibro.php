<?php

namespace App\Actions\Banco;

use App\Enums\EstadoProceso;
use App\Enums\FamiliaPrueba;
use App\Enums\ModoAsignacion;
use App\Enums\UmbralOrigen;
use App\Models\AsignacionPrueba;
use App\Models\IntentoPrueba;
use App\Support\CuposBateria;
use App\Support\PostulacionAcademica;
use App\Models\Proceso;
use App\Models\ProcesoPrueba;
use App\Models\Prueba;
use App\Models\ResultadoPrueba;

/**
 * Un libro que rota entra al sorteo por estar activo.
 * Uno de habilidad específica entra al pool de su facultad y, si la etapa
 * todavía no tiene cupo de esa familia, abre el único cupo.
 */
class PublicarLibro
{
    public function handle(Prueba $prueba): void
    {
        if ($prueba->familia === null || $prueba->familia->alterna()) {
            return;
        }

        $prueba->load('facultades');
        $facultadIds = $prueba->facultades->pluck('id');

        ProcesoPrueba::query()
            ->where('prueba_id', $prueba->id)
            ->with('procesoEtapa.proceso.convocatoria.carrera.facultad', 'procesoEtapa.proceso.solicitud.carrera.facultad')
            ->get()
            ->each(function (ProcesoPrueba $cupo) use ($prueba, $facultadIds): void {
                $proceso = $cupo->procesoEtapa?->proceso;
                $facultadId = PostulacionAcademica::facultadDesdeProceso($proceso)?->id;
                $sigue = $prueba->activa && $facultadId !== null && $facultadIds->contains($facultadId);
                if ($sigue || $this->ocupado($cupo)) {
                    return;
                }

                $hayOtroCupo = ProcesoPrueba::query()
                    ->where('proceso_etapa_id', $cupo->proceso_etapa_id)
                    ->where('id', '!=', $cupo->id)
                    ->whereHas('prueba', fn ($consulta) => $consulta->where('familia', FamiliaPrueba::HabilidadEspecifica))
                    ->exists();

                $otroLibro = $facultadId === null ? null : Prueba::query()
                    ->where('familia', FamiliaPrueba::HabilidadEspecifica)
                    ->where('activa', true)
                    ->where('id', '!=', $prueba->id)
                    ->whereHas('facultades', fn ($consulta) => $consulta->whereKey($facultadId))
                    ->orderBy('id')
                    ->first();

                if ($hayOtroCupo || $otroLibro === null) {
                    $cupo->delete();

                    return;
                }

                $cupo->update(['prueba_id' => $otroLibro->id]);
            });

        if (! $prueba->activa || $facultadIds->isEmpty()) {
            return;
        }

        $estados = [
            EstadoProceso::Borrador,
            EstadoProceso::Configuracion,
            EstadoProceso::PendienteAprobacion,
            EstadoProceso::EnCurso,
            EstadoProceso::Abierto,
            EstadoProceso::EnEvaluacion,
        ];

        $procesos = Proceso::query()
            ->whereIn('estado', $estados)
            ->where(function ($consulta) use ($facultadIds): void {
                $consulta
                    ->whereHas('convocatoria.carrera', fn ($carrera) => $carrera->whereIn('facultad_id', $facultadIds))
                    ->orWhereHas('solicitud.carrera', fn ($carrera) => $carrera->whereIn('facultad_id', $facultadIds));
            })
            ->with(['etapas.etapa', 'etapas.pruebas.prueba'])
            ->get();

        foreach ($procesos as $proceso) {
            $etapa = $proceso->etapas->first(fn ($item) => $item->etapa?->codigo === 'EVALUACION_PSICOLOGICA');
            if ($etapa === null) {
                continue;
            }

            $familia = $prueba->familia;
            if ($familia === null) {
                continue;
            }

            $objetivo = CuposBateria::cuposObjetivo($familia);
            $cuposFamilia = $etapa->pruebas->filter(
                fn (ProcesoPrueba $cupo): bool => $cupo->prueba?->familia === $familia,
            )->count();
            if ($cuposFamilia >= $objetivo) {
                continue;
            }

            $etapa->pruebas()->create([
                'prueba_id' => $prueba->id,
                'modo_asignacion' => ModoAsignacion::Fija,
                'orden' => ((int) $etapa->pruebas->max('orden')) + 1,
                'peso' => 5,
                'umbral_origen' => UmbralOrigen::Fijo,
                'obligatoria' => true,
                'tiempo_maximo_seg' => $prueba->tiempo_limite_seg,
                'limite_preguntas' => null,
                'max_intentos' => 1,
            ]);
        }
    }

    private function ocupado(ProcesoPrueba $cupo): bool
    {
        return IntentoPrueba::query()->where('proceso_prueba_id', $cupo->id)->exists()
            || ResultadoPrueba::query()->where('proceso_prueba_id', $cupo->id)->exists()
            || AsignacionPrueba::query()->where('proceso_prueba_id', $cupo->id)->exists();
    }
}