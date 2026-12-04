<?php

namespace App\Actions\Evaluacion;

use App\Enums\EstadoProceso;
use App\Enums\FamiliaPrueba;
use App\Enums\ModoAsignacion;
use App\Enums\TipoPrueba;
use App\Enums\UmbralOrigen;
use App\Models\AsignacionPrueba;
use App\Models\IntentoPrueba;
use App\Models\Proceso;
use App\Models\ProcesoEtapa;
use App\Models\ProcesoPrueba;
use App\Models\Prueba;
use App\Models\ResultadoPrueba;
use App\Support\CuposBateria;

/**
 * Ajusta los cupos de proceso_prueba según libros_por_postulante en procesos abiertos.
 */
class SincronizarCuposBateriaFamilia
{
    public function __construct(private CompactarCuposPorFamilia $compactar) {}

    public function handle(?FamiliaPrueba $soloFamilia = null): void
    {
        $familias = $soloFamilia === null ? FamiliaPrueba::cases() : [$soloFamilia];

        $estados = [
            EstadoProceso::Borrador,
            EstadoProceso::Configuracion,
            EstadoProceso::PendienteAprobacion,
            EstadoProceso::EnCurso,
            EstadoProceso::Abierto,
            EstadoProceso::EnEvaluacion,
        ];

        Proceso::query()
            ->whereIn('estado', $estados)
            ->with(['etapas.etapa', 'etapas.pruebas.prueba'])
            ->orderBy('id')
            ->each(function (Proceso $proceso) use ($familias): void {
                $psicologica = $proceso->etapas->first(
                    fn ($item) => $item->etapa?->codigo === 'EVALUACION_PSICOLOGICA',
                );
                if ($psicologica === null) {
                    return;
                }

                foreach ($familias as $familia) {
                    $this->ajustarFamilia($psicologica, $familia);
                }

                $this->compactar->handle($proceso);
            });
    }

    private function ajustarFamilia(ProcesoEtapa $etapa, FamiliaPrueba $familia): void
    {
        $objetivo = CuposBateria::cuposObjetivo($familia);

        $cupos = $etapa->pruebas
            ->filter(fn (ProcesoPrueba $cupo): bool => $cupo->prueba?->tipo === TipoPrueba::Test && $cupo->prueba->familia === $familia)
            ->sortBy(fn (ProcesoPrueba $cupo): array => [(int) ($cupo->orden ?? 0), $cupo->id])
            ->values();

        $plantilla = $cupos->first() ?? $this->plantilla($familia);
        if ($plantilla === null) {
            return;
        }

        while ($cupos->count() < $objetivo) {
            $nuevo = $etapa->pruebas()->create($this->datosDesdePlantilla($plantilla, (int) $etapa->pruebas->max('orden') + 1));
            $cupos->push($nuevo);
            $etapa->load('pruebas.prueba');
        }

        $sobrantes = $cupos->slice($objetivo);
        foreach ($sobrantes as $cupo) {
            if (! $this->ocupado($cupo)) {
                $cupo->delete();
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function datosDesdePlantilla(ProcesoPrueba $plantilla, int $orden): array
    {
        return [
            'prueba_id' => $plantilla->prueba_id,
            'modo_asignacion' => $plantilla->modo_asignacion ?? ModoAsignacion::Fija,
            'orden' => $orden,
            'peso' => $plantilla->peso,
            'umbral_origen' => $plantilla->umbral_origen ?? UmbralOrigen::Fijo,
            'obligatoria' => $plantilla->obligatoria,
            'tiempo_maximo_seg' => $plantilla->tiempo_maximo_seg,
            'limite_preguntas' => $plantilla->limite_preguntas,
            'max_intentos' => $plantilla->max_intentos ?? 1,
        ];
    }

    private function plantilla(FamiliaPrueba $familia): ?ProcesoPrueba
    {
        $prueba = Prueba::query()
            ->where('familia', $familia)
            ->where('tipo', TipoPrueba::Test)
            ->where('activa', true)
            ->orderBy('codigo')
            ->first();

        if ($prueba === null) {
            return null;
        }

        return new ProcesoPrueba([
            'prueba_id' => $prueba->id,
            'modo_asignacion' => $familia->alterna() ? ModoAsignacion::Alterna : ModoAsignacion::Fija,
            'peso' => $familia === FamiliaPrueba::HabilidadEspecifica ? 5 : 10,
            'umbral_origen' => UmbralOrigen::Fijo,
            'obligatoria' => true,
            'tiempo_maximo_seg' => $prueba->tiempo_limite_seg,
            'limite_preguntas' => null,
            'max_intentos' => 1,
        ]);
    }

    private function ocupado(ProcesoPrueba $cupo): bool
    {
        return IntentoPrueba::query()->where('proceso_prueba_id', $cupo->id)->exists()
            || ResultadoPrueba::query()->where('proceso_prueba_id', $cupo->id)->exists()
            || AsignacionPrueba::query()->where('proceso_prueba_id', $cupo->id)->exists();
    }
}