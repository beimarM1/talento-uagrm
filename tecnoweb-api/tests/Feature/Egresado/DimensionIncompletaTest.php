<?php

namespace Tests\Feature\Egresado;

use App\Actions\Evaluacion\FinalizarIntentoPrueba;
use App\Actions\Evaluacion\IniciarIntentoPrueba;
use App\Enums\EstadoEtapa;
use App\Enums\ModoAsignacion;
use App\Enums\TipoPrueba;
use App\Enums\UmbralOrigen;
use App\Models\AsignacionPrueba;
use App\Models\Carrera;
use App\Models\DimensionEvaluada;
use App\Models\Facultad;
use App\Models\Postulacion;
use App\Models\ProcesoEtapa;
use App\Models\ProcesoPrueba;
use App\Models\Prueba;
use App\Models\ResultadoDimension;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DimensionIncompletaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dimension_incompleta_usa_el_maximo_de_todos_los_items(): void
    {
        $carrera = Carrera::factory()->for(Facultad::factory()->state(['ppa_minimo' => '51.00']))->create();
        $proceso = $this->crearConvocatoria($carrera);
        $egresado = $this->crearEgresado($carrera, '70.00');

        $this->actingAs($egresado, 'sanctum')
            ->postJson(route('egresado.postulaciones.store'), ['proceso_id' => $proceso->id])
            ->assertCreated();

        $postulacion = Postulacion::query()->where('proceso_id', $proceso->id)->firstOrFail();
        $postulacion->etapas()
            ->whereHas('procesoEtapa.etapa', fn ($consulta) => $consulta->where('codigo', 'EVALUACION_PSICOLOGICA'))
            ->update(['estado' => EstadoEtapa::Pendiente->value]);

        $libro = Prueba::query()->where('codigo', 'TMMS_24')->firstOrFail();
        $libro->update(['limite_preguntas' => 2]);
        $dimension = DimensionEvaluada::query()->where('codigo', 'ATENCION_EMOCIONAL')->firstOrFail();

        foreach ([1, 2] as $orden) {
            $pregunta = $libro->preguntas()->create([
                'tipo_prueba' => TipoPrueba::Test->value,
                'dimension_id' => $dimension->id,
                'orden' => $orden,
                'enunciado' => 'Ítem '.$orden,
            ]);
            $pregunta->opciones()->create(['etiqueta' => 'A', 'texto' => 'Bajo', 'puntaje' => 1]);
            $pregunta->opciones()->create(['etiqueta' => 'B', 'texto' => 'Alto', 'puntaje' => 5]);
        }

        $etapa = ProcesoEtapa::query()
            ->where('proceso_id', $proceso->id)
            ->whereHas('etapa', fn ($consulta) => $consulta->where('codigo', 'EVALUACION_PSICOLOGICA'))
            ->firstOrFail();

        $cupo = $etapa->pruebas()->create([
            'prueba_id' => $libro->id,
            'modo_asignacion' => ModoAsignacion::Fija,
            'peso' => 10,
            'umbral_origen' => UmbralOrigen::Fijo,
            'obligatoria' => true,
        ]);

        AsignacionPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'prueba_id' => $libro->id,
        ]);

        $intento = app(IniciarIntentoPrueba::class)->handle($egresado, $postulacion->refresh(), $cupo);
        $primera = $libro->preguntas()->orderBy('orden')->firstOrFail();
        $opcionAlta = $primera->opciones()->where('etiqueta', 'B')->value('id');

        DB::table('respuesta_intento')
            ->where('intento_id', $intento->id)
            ->where('pregunta_id', $primera->id)
            ->update(['opcion_id' => $opcionAlta]);

        $resultado = app(FinalizarIntentoPrueba::class)->handle($egresado, $intento->fresh(['postulacion', 'procesoPrueba.prueba']));

        $dimensionResultado = ResultadoDimension::query()
            ->where('resultado_prueba_id', $resultado->id)
            ->where('dimension_id', $dimension->id)
            ->firstOrFail();

        $this->assertSame('5.00', (string) $dimensionResultado->puntuacion_bruta);
        $this->assertEquals(5.5, (float) $dimensionResultado->valor);
    }
}
