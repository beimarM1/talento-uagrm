<?php

namespace App\Actions\Evaluacion;

use App\Catalogos\LibrosPrueba;
use App\Enums\EstadoEtapa;
use App\Enums\FamiliaPrueba;
use App\Enums\TipoPrueba;
use App\Models\AsignacionPrueba;
use App\Models\IntentoPrueba;
use App\Support\CuposBateria;
use App\Support\PostulacionAcademica;
use App\Models\Postulacion;
use App\Models\PostulacionEtapa;
use App\Models\ProcesoPrueba;
use App\Models\Prueba;
use App\Models\ResultadoPrueba;
use Illuminate\Support\Collection;

/**
 * Asigna los libros configurados por familia (1, varios o todos los activos).
 * Habilidad específica rota entre los libros activos de la facultad del postulante.
 */
class AsignarInstrumentosPostulacion
{
    public function __construct(private CompactarCuposPorFamilia $compactar) {}

    public function handle(Postulacion $postulacion): void
    {
        $postulacion->loadMissing(['etapas', 'proceso.etapas.pruebas.prueba']);

        $etapas = $postulacion->etapas->keyBy('proceso_etapa_id');
        $cupos = $postulacion->proceso->etapas
            ->flatMap(fn ($etapa) => $etapa->pruebas)
            ->filter(fn (ProcesoPrueba $cupo): bool => $cupo->prueba?->tipo === TipoPrueba::Test)
            ->values();

        $porFamilia = $cupos
            ->filter(fn (ProcesoPrueba $cupo): bool => $cupo->prueba?->familia !== null)
            ->groupBy(fn (ProcesoPrueba $cupo): string => $cupo->prueba->familia->value);

        foreach ($porFamilia as $grupo) {
            $familia = $grupo->first()->prueba->familia;
            $limite = CuposBateria::cuposObjetivo($familia);
            $ordenados = $grupo
                ->sortBy(fn (ProcesoPrueba $cupo): array => [(int) ($cupo->orden ?? 0), $cupo->id])
                ->take($limite);

            foreach ($ordenados as $cupo) {
                $this->asignarCupo($postulacion, $etapas, $cupo, $familia);
            }
        }

        foreach ($cupos->filter(fn (ProcesoPrueba $cupo): bool => $cupo->prueba?->familia === null) as $cupo) {
            $this->asignarFijo($postulacion, $etapas, $cupo);
        }

        if ($postulacion->proceso !== null) {
            $this->compactar->handle($postulacion->proceso);
        }
    }

    /**
     * @return Collection<int, ProcesoPrueba>
     */
    public function cuposVisibles(Postulacion $postulacion): Collection
    {
        $cupos = ProcesoPrueba::query()
            ->with('prueba')
            ->whereHas('procesoEtapa', fn ($consulta) => $consulta->where('proceso_id', $postulacion->proceso_id))
            ->whereHas('prueba', fn ($consulta) => $consulta->where('tipo', TipoPrueba::Test)->whereNotNull('familia'))
            ->get();

        if ($cupos->isEmpty()) {
            return $cupos;
        }

        return $cupos
            ->groupBy(fn (ProcesoPrueba $cupo): string => $cupo->prueba->familia->value)
            ->flatMap(function (Collection $grupo): Collection {
                $familia = $grupo->first()->prueba->familia;
                $limite = CuposBateria::cuposObjetivo($familia);

                return $grupo
                    ->sortBy(fn (ProcesoPrueba $cupo): array => [(int) ($cupo->orden ?? 0), $cupo->id])
                    ->take($limite)
                    ->values();
            })
            ->values();
    }

    /**
     * @param  Collection<int, PostulacionEtapa>  $etapas
     */
    private function asignarCupo(Postulacion $postulacion, Collection $etapas, ProcesoPrueba $cupo, FamiliaPrueba $familia): void
    {
        $ids = collect([$cupo->id]);
        $conProgreso = $this->idsConProgreso($postulacion->id, $ids);

        if ($conProgreso->isNotEmpty()) {
            return;
        }

        $yaAsignado = AsignacionPrueba::query()
            ->where('postulacion_id', $postulacion->id)
            ->where('proceso_prueba_id', $cupo->id)
            ->exists();

        if ($yaAsignado || ! $this->etapaHabilitada($etapas->get($cupo->proceso_etapa_id))) {
            return;
        }

        $excluir = $this->pruebasYaAsignadasEnFamilia($postulacion, $familia);

        AsignacionPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'prueba_id' => $this->elegir($postulacion, $cupo, $excluir),
        ]);
    }

    /**
     * @param  Collection<int, PostulacionEtapa>  $etapas
     */
    private function asignarFijo(Postulacion $postulacion, Collection $etapas, ProcesoPrueba $cupo): void
    {
        $yaExiste = AsignacionPrueba::query()
            ->where('postulacion_id', $postulacion->id)
            ->where('proceso_prueba_id', $cupo->id)
            ->exists();

        if ($yaExiste || ! $this->etapaHabilitada($etapas->get($cupo->proceso_etapa_id))) {
            return;
        }

        AsignacionPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'prueba_id' => $cupo->prueba_id,
        ]);
    }

    /**
     * @param  Collection<int, int>  $cupoIds
     * @return Collection<int, int>
     */
    private function idsConProgreso(int $postulacionId, Collection $cupoIds): Collection
    {
        $intentos = IntentoPrueba::query()
            ->where('postulacion_id', $postulacionId)
            ->whereIn('proceso_prueba_id', $cupoIds)
            ->pluck('proceso_prueba_id');

        $resultados = ResultadoPrueba::query()
            ->where('postulacion_id', $postulacionId)
            ->whereIn('proceso_prueba_id', $cupoIds)
            ->pluck('proceso_prueba_id');

        return $intentos->merge($resultados)->unique()->values();
    }

    private function etapaHabilitada(?PostulacionEtapa $etapa): bool
    {
        return in_array($etapa?->estado, [
            EstadoEtapa::Pendiente,
            EstadoEtapa::EnCurso,
            EstadoEtapa::EnRevision,
            EstadoEtapa::Aprobada,
            EstadoEtapa::Reprobada,
        ], true);
    }

    /**
     * @param  Collection<int, int>  $excluirPruebaIds
     */
    private function elegir(Postulacion $postulacion, ProcesoPrueba $cupo, Collection $excluirPruebaIds): int
    {
        $familia = $cupo->prueba?->familia;
        if ($familia === null) {
            return $cupo->prueba_id;
        }

        $candidatas = $this->librosDeFamilia($postulacion, $familia)
            ->whereNotIn('id', $excluirPruebaIds->all());

        if ($candidatas->isEmpty()) {
            $candidatas = $this->librosDeFamilia($postulacion, $familia);
        }

        if ($candidatas->isEmpty()) {
            return $cupo->prueba_id;
        }

        $conteos = AsignacionPrueba::query()
            ->whereIn('prueba_id', $candidatas->pluck('id'))
            ->whereHas('postulacion', fn ($consulta) => $consulta->where('proceso_id', $postulacion->proceso_id))
            ->selectRaw('prueba_id, count(*) as total')
            ->groupBy('prueba_id')
            ->pluck('total', 'prueba_id');

        return $candidatas
            ->sortBy(fn (Prueba $prueba): array => [(int) ($conteos[$prueba->id] ?? 0), $prueba->id])
            ->first()
            ->id;
    }

    /**
     * @return Collection<int, int>
     */
    private function pruebasYaAsignadasEnFamilia(Postulacion $postulacion, FamiliaPrueba $familia): Collection
    {
        return AsignacionPrueba::query()
            ->where('postulacion_id', $postulacion->id)
            ->whereHas('prueba', fn ($consulta) => $consulta->where('familia', $familia))
            ->pluck('prueba_id');
    }

    /**
     * @return Collection<int, Prueba>
     */
    private function librosDeFamilia(Postulacion $postulacion, FamiliaPrueba $familia): Collection
    {
        $base = Prueba::query()
            ->where('familia', $familia)
            ->where('activa', true)
            ->where('tipo', TipoPrueba::Test)
            ->whereHas('preguntas')
            ->orderBy('id');

        if ($familia === FamiliaPrueba::HabilidadEspecifica) {
            $facultad = PostulacionAcademica::facultad($postulacion);
            if ($facultad === null) {
                return collect();
            }

            $vinculadas = (clone $base)
                ->whereHas('facultades', fn ($consulta) => $consulta->whereKey($facultad->id))
                ->get();
            if ($vinculadas->isNotEmpty()) {
                return $vinculadas;
            }

            $porDefecto = (clone $base)
                ->whereIn('codigo', LibrosPrueba::trioPorFacultad($facultad))
                ->get();
            if ($porDefecto->isNotEmpty()) {
                return $porDefecto;
            }

            return collect();
        }

        return $base->get();
    }
}