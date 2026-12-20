<?php

namespace Tests\Feature\Evaluador;

use App\Actions\Evaluacion\IniciarIntentoPrueba;
use App\Enums\CodigoRol;
use App\Enums\EstadoEtapa;
use App\Enums\EstadoIntento;
use App\Enums\ModoAsignacion;
use App\Enums\TipoPrueba;
use App\Enums\UmbralOrigen;
use App\Models\AsignacionPrueba;
use App\Models\Carrera;
use App\Models\Facultad;
use App\Models\IntentoPrueba;
use App\Models\Postulacion;
use App\Models\ProcesoEtapa;
use App\Models\ProcesoPrueba;
use App\Models\Prueba;
use App\Models\ResultadoPrueba;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InformeCompletitudTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_informe_cuenta_solo_respuestas_16pf_con_opcion(): void
    {
        [$egresado, $admin, $postulacion, $cupo] = $this->postulacionPsicologica();
        $libro = Prueba::query()->where('codigo', '16PF_FORMA_A')->firstOrFail();
        $libro->update(['limite_preguntas' => 3]);
        $this->crearPreguntas($libro, 3);

        $intento = app(IniciarIntentoPrueba::class)->handle($egresado, $postulacion->refresh(), $cupo);
        $this->responderPrimera($intento);

        $informe = $this->actingAs($admin, 'sanctum')
            ->getJson(route('evaluador.postulaciones.informe', $postulacion));

        $informe->assertOk()
            ->assertJsonPath('data.completitud.preguntas_16pf_respondidas', 1)
            ->assertJsonPath('data.completitud.preguntas_16pf_esperadas', 3)
            ->assertJsonPath('data.completitud.personalidad_16pf_completa', false);
        $this->assertSame(3, $intento->respuestas()->count());
    }

    public function test_inteligencia_y_especifica_no_quedan_completas_solo_por_el_puntaje(): void
    {
        [$egresado, $admin, $postulacion] = $this->postulacionPsicologica();
        $inteligencia = $this->agregarCupo($postulacion, 'DOMINOS_D48', 10);
        $especifica = $this->agregarCupo($postulacion, 'TEST_LECTURA_COMPRENSIVA', 10);

        $this->resultadoSinRespuestas($postulacion, $inteligencia, 80);
        $this->resultadoSinRespuestas($postulacion, $especifica, 70);

        $informe = $this->actingAs($admin, 'sanctum')
            ->getJson(route('evaluador.postulaciones.informe', $postulacion));

        $informe->assertOk()
            ->assertJsonPath('data.completitud.inteligencia_completa', false)
            ->assertJsonPath('data.completitud.especificas_completas', false)
            ->assertJsonPath('data.resumen_puntajes.inteligencia.puntaje', 80);

        $this->completarIntento($postulacion, $inteligencia);
        $this->completarIntento($postulacion, $especifica);

        $this->actingAs($admin, 'sanctum')
            ->getJson(route('evaluador.postulaciones.informe', $postulacion))
            ->assertOk()
            ->assertJsonPath('data.completitud.inteligencia_completa', true)
            ->assertJsonPath('data.completitud.especificas_completas', true);

        $this->assertNotNull($egresado->id);
    }

    public function test_el_puntaje_total_queda_vacio_si_faltan_pruebas(): void
    {
        [, $admin, $postulacion] = $this->postulacionPsicologica();

        $informe = $this->actingAs($admin, 'sanctum')
            ->getJson(route('evaluador.postulaciones.informe', $postulacion));

        $informe->assertOk()
            ->assertJsonPath('data.resumen_puntajes.total_general.puntaje', null)
            ->assertJsonPath('data.informe_ejecutivo.totales.puntaje_total', null);

        $this->assertNotNull(
            ResultadoPrueba::query()->where('postulacion_id', $postulacion->id)->first(),
        );
    }

    /**
     * @return array{0: Usuario, 1: Usuario, 2: Postulacion, 3: ProcesoPrueba}
     */
    private function postulacionPsicologica(): array
    {
        $carrera = Carrera::factory()->for(Facultad::factory()->state(['ppa_minimo' => '51.00']))->create();
        $proceso = $this->crearConvocatoria($carrera);
        $egresado = $this->crearEgresado($carrera, '70.00');
        $admin = Usuario::factory()->conRol(CodigoRol::Admin)->create();

        $this->actingAs($egresado, 'sanctum')
            ->postJson(route('egresado.postulaciones.store'), ['proceso_id' => $proceso->id])
            ->assertCreated();

        $postulacion = Postulacion::query()->where('proceso_id', $proceso->id)->firstOrFail();
        $postulacion->etapas()
            ->whereHas('procesoEtapa.etapa', fn ($consulta) => $consulta->where('codigo', 'EVALUACION_PSICOLOGICA'))
            ->update(['estado' => EstadoEtapa::Pendiente->value]);

        $libro = Prueba::query()->where('codigo', '16PF_FORMA_A')->firstOrFail();
        $cupo = ProcesoPrueba::query()
            ->where('prueba_id', $libro->id)
            ->whereHas('procesoEtapa', fn ($consulta) => $consulta->where('proceso_id', $proceso->id))
            ->firstOrFail();

        AsignacionPrueba::query()->firstOrCreate(
            [
                'postulacion_id' => $postulacion->id,
                'proceso_prueba_id' => $cupo->id,
            ],
            ['prueba_id' => $libro->id],
        );

        return [$egresado, $admin, $postulacion->fresh(), $cupo];
    }

    private function agregarCupo(Postulacion $postulacion, string $codigo, float $peso): ProcesoPrueba
    {
        $libro = Prueba::query()->where('codigo', $codigo)->firstOrFail();
        $libro->update(['limite_preguntas' => 2]);
        $this->crearPreguntas($libro, 2);

        $etapa = ProcesoEtapa::query()
            ->where('proceso_id', $postulacion->proceso_id)
            ->whereHas('etapa', fn ($consulta) => $consulta->where('codigo', 'EVALUACION_PSICOLOGICA'))
            ->firstOrFail();

        $cupo = $etapa->pruebas()->create([
            'prueba_id' => $libro->id,
            'modo_asignacion' => ModoAsignacion::Fija,
            'peso' => $peso,
            'umbral_origen' => UmbralOrigen::Fijo,
            'obligatoria' => true,
        ]);

        AsignacionPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'prueba_id' => $libro->id,
        ]);

        return $cupo;
    }

    private function resultadoSinRespuestas(Postulacion $postulacion, ProcesoPrueba $cupo, float $puntaje): void
    {
        $libro = $cupo->prueba;
        $intento = IntentoPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'nro_intento' => 1,
            'estado' => EstadoIntento::Finalizado,
            'iniciado_en' => now(),
            'finalizado_en' => now(),
        ]);

        foreach ($libro->preguntas as $pregunta) {
            DB::table('respuesta_intento')->insert([
                'intento_id' => $intento->id,
                'pregunta_id' => $pregunta->id,
                'opcion_id' => null,
                'respondida_en' => now(),
            ]);
        }

        ResultadoPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'intento_id' => $intento->id,
            'puntaje_bruto' => $puntaje,
            'puntaje_maximo' => 100,
            'umbral_aplicado' => 50,
            'aprobada' => true,
            'calificado_en' => now(),
        ]);
    }

    private function completarIntento(Postulacion $postulacion, ProcesoPrueba $cupo): void
    {
        $intento = IntentoPrueba::query()
            ->where('postulacion_id', $postulacion->id)
            ->where('proceso_prueba_id', $cupo->id)
            ->firstOrFail();

        foreach ($cupo->prueba->preguntas as $pregunta) {
            DB::table('respuesta_intento')
                ->where('intento_id', $intento->id)
                ->where('pregunta_id', $pregunta->id)
                ->update(['opcion_id' => $pregunta->opciones()->value('id')]);
        }
    }

    private function crearPreguntas(Prueba $prueba, int $cantidad): void
    {
        for ($orden = 1; $orden <= $cantidad; $orden++) {
            $pregunta = $prueba->preguntas()->create([
                'tipo_prueba' => TipoPrueba::Test->value,
                'orden' => $orden,
                'enunciado' => 'Ítem '.$orden.' de '.$prueba->codigo,
            ]);
            $pregunta->opciones()->create([
                'etiqueta' => 'A',
                'texto' => 'Opción A',
                'puntaje' => 1,
            ]);
        }
    }

    private function responderPrimera(IntentoPrueba $intento): void
    {
        $fila = DB::table('respuesta_intento')->where('intento_id', $intento->id)->orderBy('pregunta_id')->first();
        $opcionId = DB::table('opcion_pregunta')->where('pregunta_id', $fila->pregunta_id)->value('id');

        DB::table('respuesta_intento')
            ->where('intento_id', $intento->id)
            ->where('pregunta_id', $fila->pregunta_id)
            ->update(['opcion_id' => $opcionId]);
    }
}
