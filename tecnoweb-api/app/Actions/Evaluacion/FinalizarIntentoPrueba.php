<?php

namespace App\Actions\Evaluacion;

use App\Enums\EstadoIntento;
use App\Enums\MotivoNoAprobacion;
use App\Models\IntentoPrueba;
use App\Models\Pregunta;
use App\Models\ResultadoDimension;
use App\Models\ResultadoPrueba;
use App\Models\Usuario;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalizarIntentoPrueba
{
    public function handle(Usuario $usuario, IntentoPrueba $intento): ResultadoPrueba
    {
        if ($intento->postulacion->persona_id !== $usuario->persona?->id) {
            throw ValidationException::withMessages([
                'intento' => 'No tiene autorización sobre este intento de evaluación.',
            ]);
        }

        if ($intento->estado !== EstadoIntento::EnCurso) {
            if ($intento->estado === EstadoIntento::Finalizado) {
                $resultadoExistente = ResultadoPrueba::where('intento_id', $intento->id)->first();
                if ($resultadoExistente) {
                    return $resultadoExistente;
                }
            }

            throw ValidationException::withMessages([
                'intento' => 'El intento no se encuentra en curso.',
            ]);
        }

        return Auditoria::comoUsuario($usuario->id, function () use ($intento): ResultadoPrueba {
            $procesoPrueba = $intento->procesoPrueba;
            $prueba = $procesoPrueba->prueba;
            $postulacion = $intento->postulacion;

            // 1. Finalizar intento
            $intento->update([
                'estado' => EstadoIntento::Finalizado,
                'finalizado_en' => now(),
            ]);

            $respondidas = $intento->respuestas()->whereNotNull('opcion_id')->count();
            $totalEsperadas = (int) ($prueba->limite_preguntas
                ?? Pregunta::query()->where('prueba_id', $prueba->id)->count());
            if ($totalEsperadas <= 0) {
                $totalEsperadas = max($respondidas, 1);
            }
            $bateriaCompleta = $respondidas >= $totalEsperadas;

            // 2. Calcular puntaje máximo posible de las preguntas asignadas a este intento
            $preguntasAsignadasIds = $intento->respuestas()->pluck('pregunta_id');

            if ($preguntasAsignadasIds->isNotEmpty()) {
                $preguntas = Pregunta::whereIn('id', $preguntasAsignadasIds)->with('opciones')->get();
            } else {
                $preguntas = Pregunta::where('prueba_id', $prueba->id)->with('opciones')->get();
            }

            $puntajeMaximo = 0.0;
            foreach ($preguntas as $p) {
                $maxOpcion = $p->opciones->max('puntaje') ?? 1.0;
                $puntajeMaximo += (float) $maxOpcion;
            }

            if ($puntajeMaximo <= 0) {
                $puntajeMaximo = 100.0;
            }

            // 3. Calcular puntaje bruto obtenido a través de las opciones marcadas
            $puntajeBruto = (float) DB::table('talento.respuesta_intento as r')
                ->join('talento.opcion_pregunta as o', 'r.opcion_id', '=', 'o.id')
                ->where('r.intento_id', $intento->id)
                ->sum('o.puntaje');

            // Asegurar que puntaje bruto no exceda el máximo
            $puntajeBruto = min($puntajeBruto, $puntajeMaximo);

            // 4. Evaluar umbral de aprobación
            $umbral = $procesoPrueba->puntaje_minimo ?? 50.00;
            $puntajeNormalizado = round(($puntajeBruto / $puntajeMaximo) * 100, 2);
            $codigoPrueba = $prueba->codigo;
            $tiempoAgotado = false;

            if ($this->esPruebaDePerfil($codigoPrueba)) {
                // TMMS-24, 16PF, etc.: no hay “nota de aprobación” por %; cuenta completar la batería.
                $aprobada = $bateriaCompleta;
                $motivoNoAprobacion = $aprobada ? null : MotivoNoAprobacion::Otro;
            } else {
                $aprobada = $puntajeNormalizado >= (float) $umbral;
                $motivoNoAprobacion = $aprobada ? null : ($tiempoAgotado ? MotivoNoAprobacion::TiempoAgotado : MotivoNoAprobacion::PuntajeBajo);
            }

            // 5. Registrar resultado de la prueba
            $resultado = ResultadoPrueba::updateOrCreate(
                [
                    'postulacion_id' => $postulacion->id,
                    'proceso_prueba_id' => $procesoPrueba->id,
                ],
                [
                    'intento_id' => $intento->id,
                    'puntaje_bruto' => $puntajeBruto,
                    'puntaje_maximo' => $puntajeMaximo,
                    'umbral_aplicado' => $umbral,
                    'aprobada' => $aprobada,
                    'motivo_no_aprobacion' => $motivoNoAprobacion,
                    'calificado_en' => now(),
                ]
            );

            $es16Pf = in_array($codigoPrueba, ['16PF_FORMA_A', '16PF_FORMA_B'], true);

            if ($es16Pf) {
                app(CalificarDimensiones16Pf::class)->aplicar(
                    $resultado,
                    (int) $intento->id,
                    $preguntas,
                    $bateriaCompleta,
                    true,
                );
                $resultado->forceFill([
                    'valido_psicometrico' => $bateriaCompleta,
                    'motivo_invalidez_psicometrica' => $bateriaCompleta ? null : 'BATERIA_INCOMPLETA',
                ])->save();
            } else {
                $resultado->forceFill([
                    'valido_psicometrico' => true,
                    'motivo_invalidez_psicometrica' => null,
                ])->save();

                // 5.1 Calcular y registrar valores para cada dimensión (decatipos 1-10) en otras pruebas
                $dimensionesIds = $preguntas->pluck('dimension_id')->filter()->unique();

                $respuestasIntento = DB::table('talento.respuesta_intento as r')
                    ->join('talento.opcion_pregunta as o', 'r.opcion_id', '=', 'o.id')
                    ->where('r.intento_id', $intento->id)
                    ->select('r.pregunta_id', 'o.puntaje')
                    ->get()
                    ->keyBy('pregunta_id');

                foreach ($dimensionesIds as $dimId) {
                    $preguntasDim = $preguntas->where('dimension_id', $dimId);
                    $puntosObtenidosDim = 0.0;
                    $puntosMaximosDim = 0.0;
                    $tieneRespuesta = false;

                    foreach ($preguntasDim as $pDim) {
                        $puntosMaximosDim += (float) ($pDim->opciones->max('puntaje') ?? 2.0);
                        if ($respuestasIntento->has($pDim->id)) {
                            $puntosObtenidosDim += (float) $respuestasIntento->get($pDim->id)->puntaje;
                            $tieneRespuesta = true;
                        }
                    }

                    if (! $tieneRespuesta || $puntosMaximosDim <= 0) {
                        if ($bateriaCompleta && $puntosMaximosDim <= 0) {
                            $decatipo = 5.50;
                        } else {
                            ResultadoDimension::query()
                                ->where('resultado_prueba_id', $resultado->id)
                                ->where('dimension_id', $dimId)
                                ->delete();

                            continue;
                        }
                    } else {
                        $ratio = $puntosObtenidosDim / $puntosMaximosDim;
                        $decatipo = round(1.0 + ($ratio * 9.0), 2);
                    }

                    $decatipo = max(1.0, min(10.0, $decatipo));

                    ResultadoDimension::updateOrCreate(
                        [
                            'resultado_prueba_id' => $resultado->id,
                            'dimension_id' => $dimId,
                        ],
                        [
                            'valor' => $decatipo,
                            'puntuacion_bruta' => round($puntosObtenidosDim, 2),
                        ]
                    );
                }
            }

            $resultado->setRelation('progreso', (object) [
                'respondidas' => $respondidas,
                'total' => $totalEsperadas,
                'completa' => $bateriaCompleta,
            ]);

            app(AvanzarEtapaTrasResultados::class)->handle($postulacion, $procesoPrueba->procesoEtapa);

            app(AsignarInstrumentosPostulacion::class)->handle($postulacion->refresh());

            return $resultado;
        });
    }

    private function esPruebaDePerfil(string $codigo): bool
    {
        return in_array($codigo, [
            '16PF_FORMA_A',
            '16PF_FORMA_B',
            'TEST_HABILIDADES_BLANDAS',
            'TMMS_24',
            'TEST_INTELIGENCIA_EMOCIONAL',
        ], true);
    }
}
