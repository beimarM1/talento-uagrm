<?php

namespace Database\Seeders\Concerns;

use App\Catalogos\DimensionesInteligenciaEmocional;
use App\Catalogos\ItemsTmms24;
use App\Catalogos\LibrosPrueba;
use App\Models\DimensionEvaluada;
use App\Models\OpcionPregunta;
use App\Models\Pregunta;
use App\Models\Prueba;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Carga bancos TMMS-24 en libros de familia HABILIDAD_BLANDA.
 */
final class SiembraBancoTmms24
{
    public const CODIGO_OFICIAL = 'TMMS_24';

    public const CODIGO_FORMA_B = 'TEST_HABILIDADES_BLANDAS';

    /** @var array<string, array{nombre: string, orden: int}> */
    private const DIMENSIONES_TMMS = [
        'ATENCION_EMOCIONAL' => ['nombre' => 'Atención emocional', 'orden' => 17],
        'CLARIDAD_EMOCIONAL' => ['nombre' => 'Claridad emocional', 'orden' => 18],
        'REPARACION_EMOCIONAL' => ['nombre' => 'Reparación emocional', 'orden' => 19],
    ];

    /** @var list<array{etiqueta: string, texto: string, puntaje: string}> */
    private const OPCIONES_LIKERT_TMMS = [
        ['etiqueta' => '1', 'texto' => 'Nada de acuerdo', 'puntaje' => '1.00'],
        ['etiqueta' => '2', 'texto' => 'Algo de acuerdo', 'puntaje' => '2.00'],
        ['etiqueta' => '3', 'texto' => 'Bastante de acuerdo', 'puntaje' => '3.00'],
        ['etiqueta' => '4', 'texto' => 'Muy de acuerdo', 'puntaje' => '4.00'],
        ['etiqueta' => '5', 'texto' => 'Totalmente de acuerdo', 'puntaje' => '5.00'],
    ];

    /**
     * @param  bool  $forzarReemplazo  Si es true, borra ítems y respuestas aunque ya exista un banco con datos.
     */
    public static function ejecutar(
        string $codigoPrueba,
        ?Command $command = null,
        bool $forzarReemplazo = false,
    ): void {
        $prueba = Prueba::query()->where('codigo', $codigoPrueba)->firstOrFail();

        $command?->info("Poblando {$prueba->nombre} [{$prueba->codigo}] (ID: {$prueba->id})…");

        $afirmaciones = $codigoPrueba === self::CODIGO_FORMA_B
            ? ItemsTmms24::afirmacionesOrdenFormaB()
            : ItemsTmms24::afirmaciones();

        DB::transaction(function () use ($prueba, $command, $forzarReemplazo, $afirmaciones): void {
            $dimensionesIds = self::asegurarDimensiones();

            $totalEsperado = DimensionesInteligenciaEmocional::TOTAL_ITEMS;
            $actual = Pregunta::query()->where('prueba_id', $prueba->id)->count();

            if (! $forzarReemplazo && $actual === $totalEsperado) {
                self::actualizarMetadatosPrueba($prueba);

                return;
            }

            self::retirarItemsExtra($prueba->id, $command);

            $actual = Pregunta::query()->where('prueba_id', $prueba->id)->count();
            if (! $forzarReemplazo && $actual === $totalEsperado) {
                self::actualizarMetadatosPrueba($prueba);

                return;
            }

            if (! $forzarReemplazo) {
                $referenciada = DB::table('talento.respuesta_intento as r')
                    ->join('talento.pregunta as p', 'r.pregunta_id', '=', 'p.id')
                    ->where('p.prueba_id', $prueba->id)
                    ->exists();

                if ($referenciada && $actual > 0) {
                    $command?->warn("Hay respuestas en el banco ({$actual} ítems); no se reemplazó el libro completo.");

                    return;
                }
            }

            if ($forzarReemplazo && $actual > 0) {
                $command?->warn('Reemplazo forzado: se eliminan ítems y respuestas de intentos ligadas a este libro.');
            }

            LimpiaPreguntasPrueba::ejecutar($prueba->id);

            $nroOrden = 1;
            foreach ($afirmaciones as $item) {
                self::crearPreguntaLikert(
                    $prueba->id,
                    $dimensionesIds[$item['dimension']],
                    $nroOrden++,
                    $item['texto'],
                );
            }

            self::actualizarMetadatosPrueba($prueba);
        });

        $totalPreguntas = Pregunta::where('prueba_id', $prueba->id)->count();
        $command?->info("✓ {$totalPreguntas} preguntas en [{$prueba->codigo}].");
    }

    /**
     * @return array<string, int>
     */
    private static function asegurarDimensiones(): array
    {
        $dimensionesIds = [];
        foreach (self::DIMENSIONES_TMMS as $codigo => $datos) {
            $dim = DimensionEvaluada::query()->updateOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $datos['nombre'],
                    'tipo' => 'HABILIDAD_BLANDA',
                    'orden' => $datos['orden'],
                ]
            );
            $dimensionesIds[$codigo] = $dim->id;
        }

        return $dimensionesIds;
    }

    private static function retirarItemsExtra(int $pruebaId, ?Command $command): void
    {
        $extraIds = Pregunta::query()
            ->where('prueba_id', $pruebaId)
            ->where('orden', '>', DimensionesInteligenciaEmocional::TOTAL_ITEMS)
            ->pluck('id');

        if ($extraIds->isEmpty()) {
            return;
        }

        LimpiaPreguntasPrueba::borrarPorIds($extraIds);
        OpcionPregunta::query()->whereIn('pregunta_id', $extraIds)->delete();
        Pregunta::query()->whereIn('id', $extraIds)->delete();

        $command?->info('✓ Eliminados ítems extra (orden > 24) del libro.');
    }

    private static function crearPreguntaLikert(int $pruebaId, int $dimensionId, int $orden, string $enunciado): void
    {
        $pregunta = Pregunta::query()->create([
            'prueba_id' => $pruebaId,
            'tipo_prueba' => 'TEST',
            'dimension_id' => $dimensionId,
            'orden' => $orden,
            'enunciado' => $enunciado,
            'imagen_archivo_id' => null,
        ]);

        $opcionesData = [];
        foreach (self::OPCIONES_LIKERT_TMMS as $opc) {
            $opcionesData[] = [
                'pregunta_id' => $pregunta->id,
                'etiqueta' => $opc['etiqueta'],
                'texto' => $opc['texto'],
                'puntaje' => $opc['puntaje'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        OpcionPregunta::query()->insert($opcionesData);
    }

    private static function actualizarMetadatosPrueba(Prueba $prueba): void
    {
        $libro = LibrosPrueba::definicionPorCodigo($prueba->codigo);
        $total = Pregunta::query()->where('prueba_id', $prueba->id)->count();

        $prueba->update([
            'nombre' => $libro['nombre'] ?? $prueba->nombre,
            'descripcion' => $libro['descripcion'] ?? $prueba->descripcion,
            'tiempo_limite_seg' => $libro['tiempo_limite_seg'] ?? 1200,
            'limite_preguntas' => $total,
            'familia' => 'HABILIDAD_BLANDA',
            'activa' => true,
            'es_plantilla' => true,
        ]);
    }
}