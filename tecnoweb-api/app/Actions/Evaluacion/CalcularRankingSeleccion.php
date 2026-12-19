<?php

namespace App\Actions\Evaluacion;

use App\Enums\EstadoEtapa;
use App\Enums\EstadoPostulacion;
use App\Enums\EstadoProceso;
use App\Models\Postulacion;
use App\Models\PostulacionEtapa;
use App\Models\Proceso;
use App\Models\ProcesoEtapa;
use App\Models\RankingResultado;
use Illuminate\Support\Collection;

class CalcularRankingSeleccion
{
    /** @return array{candidatos: Collection, bloqueo: ?string, publicado: bool, publicado_en: mixed, vacantes: int} */
    public function handle(Proceso $proceso): array
    {
        $vacantes = min($proceso->top_n, $proceso->solicitud?->vacantes ?? $proceso->top_n);
        $publicados = $proceso->rankings()->where(fn ($q) => $q->where('visible', true)->orWhereNotNull('publicado_en'))
            ->with('postulacion.persona.usuario')->get();

        if ($publicados->isNotEmpty()) {
            $candidatos = $publicados->map(fn (RankingResultado $fila): array => [
                ...$this->identidad($fila->postulacion),
                'posicion' => $fila->posicion,
                'es_top' => $fila->es_top,
                'puntaje_total' => (float) $fila->puntaje_total,
                'desglose' => $fila->desglose ?? [],
                'resultado' => $fila->postulacion->estado === EstadoPostulacion::Aprobada ? 'Seleccionado' : 'Reserva',
            ]);

            return [
                'candidatos' => $candidatos,
                'bloqueo' => null,
                'publicado' => true,
                'publicado_en' => $publicados->first()->publicado_en,
                'vacantes' => $vacantes,
            ];
        }

        $etapas = $proceso->etapas()->where('activa', true)->with('pruebas.prueba')->get();
        $pruebas = $etapas->flatMap(fn (ProcesoEtapa $etapa) => $etapa->pruebas)->where('peso', '>', 0);
        $suma = round($pruebas->sum('peso'), 2);
        $bloqueo = match (true) {
            in_array($proceso->estado, [EstadoProceso::Cancelado, EstadoProceso::Cerrado, EstadoProceso::InformeEmitido], true) => 'Este proceso ya finalizó.',
            $vacantes < 1 => 'No hay plazas disponibles.',
            $suma !== 100.0 => "Las ponderaciones suman {$suma} %. Deben sumar 100 %.",
            default => null,
        };

        $postulaciones = $proceso->postulaciones()
            ->whereIn('estado', [EstadoPostulacion::Inscrita, EstadoPostulacion::EnProceso])
            ->with(['persona.usuario', 'resultados', 'etapas.procesoEtapa.etapa'])->get();

        $candidatos = $postulaciones->map(function (Postulacion $postulacion) use ($pruebas, $suma): array {
            $resultados = $postulacion->resultados->keyBy('proceso_prueba_id');
            $seleccion = $postulacion->etapas->first(fn (PostulacionEtapa $etapa): bool => $etapa->procesoEtapa->activa && $etapa->procesoEtapa->etapa->codigo === 'SELECCION');
            $desglose = [];
            $total = 0;
            $pendiente = $seleccion?->estado !== EstadoEtapa::Pendiente;

            foreach ($pruebas as $prueba) {
                $resultado = $resultados->get($prueba->id);
                $nota = $resultado?->puntaje_normalizado;
                $peso = (float) $prueba->peso;
                $pendiente = $pendiente || $nota === null;
                $aporte = $nota === null ? null : (float) $nota * $peso / 100;
                $total += $aporte ?? 0;
                $desglose[] = [
                    'proceso_prueba_id' => $prueba->id,
                    'prueba_id' => $prueba->prueba_id,
                    'codigo' => $prueba->prueba->codigo,
                    'nombre' => $prueba->prueba->nombre,
                    'peso' => $peso,
                    'puntaje_bruto' => $resultado ? (float) $resultado->puntaje_bruto : null,
                    'puntaje_maximo' => $resultado ? (float) $resultado->puntaje_maximo : null,
                    'puntaje_normalizado' => $nota === null ? null : (float) $nota,
                    'aprobada' => $resultado?->aprobada,
                    'aporte_ponderado' => $aporte === null ? null : round($aporte, 2),
                ];
            }

            return [
                ...$this->identidad($postulacion),
                'desglose' => $desglose,
                'puntaje_total' => $pendiente || $suma !== 100.0 ? null : round($total, 2),
                'resultado' => $pendiente ? 'Pendiente' : 'Sin clasificar',
            ];
        })->sortBy([(fn (array $a, array $b): int => ($a['puntaje_total'] === null) <=> ($b['puntaje_total'] === null)), ['puntaje_total', 'desc'], ['postulacion_id', 'asc']])->values();

        if ($candidatos->isEmpty()) {
            $bloqueo ??= 'No hay postulaciones activas.';
        } elseif ($candidatos->contains('resultado', 'Pendiente')) {
            $bloqueo ??= 'Quedan evaluaciones pendientes o postulaciones que aún no llegaron a selección.';
        }

        $candidatos = $candidatos->map(function (array $fila, int $indice) use ($vacantes): array {
            $fila['posicion'] = $fila['puntaje_total'] === null ? null : $indice + 1;
            $fila['es_top'] = $fila['posicion'] !== null && $fila['posicion'] <= $vacantes;
            if ($fila['posicion'] !== null) {
                $fila['resultado'] = $fila['es_top'] ? 'Preseleccionado' : 'Reserva';
            }

            return $fila;
        });

        return ['candidatos' => $candidatos, 'bloqueo' => $bloqueo, 'publicado' => false, 'publicado_en' => null, 'vacantes' => $vacantes];
    }

    /** @return array<string, mixed> */
    private function identidad(Postulacion $postulacion): array
    {
        return [
            'postulacion_id' => $postulacion->id,
            'codigo_postulacion' => $postulacion->codigo,
            'postulante' => [
                'nombre_completo' => $postulacion->persona?->nombre_completo,
                'ci' => $postulacion->persona?->ci,
                'correo' => $postulacion->persona?->usuario?->correo,
            ],
        ];
    }
}
