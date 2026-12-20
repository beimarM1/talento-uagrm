<?php

namespace Tests\Feature\Egresado;

use App\Actions\Evaluacion\AvanzarEtapaTrasResultados;
use App\Enums\EstadoEtapa;
use App\Enums\EstadoPostulacion;
use App\Models\AsignacionPrueba;
use App\Models\Carrera;
use App\Models\Facultad;
use App\Models\Postulacion;
use App\Models\ProcesoPrueba;
use App\Models\Prueba;
use App\Models\ResultadoPrueba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvanceEtapa16PfTest extends TestCase
{
    use RefreshDatabase;

    public function test_16pf_completo_con_perfil_bajo_aprueba_la_etapa(): void
    {
        [$postulacion, $cupo] = $this->postulacionCon16Pf();

        ResultadoPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'puntaje_bruto' => 40,
            'puntaje_maximo' => 374,
            'umbral_aplicado' => 0,
            'aprobada' => true,
            'valido_psicometrico' => true,
            'calificado_en' => now(),
        ]);

        app(AvanzarEtapaTrasResultados::class)->handle(
            $postulacion->fresh(['etapas.procesoEtapa.etapa']),
            $cupo->procesoEtapa,
        );

        $this->assertSame(
            EstadoEtapa::Aprobada,
            $this->estadoEtapa($postulacion, 'EVALUACION_PSICOLOGICA'),
        );
        $this->assertSame(
            EstadoEtapa::Pendiente,
            $this->estadoEtapa($postulacion, 'ANALISIS_CV'),
        );
        $this->assertSame(EstadoPostulacion::EnProceso, $postulacion->fresh()->estado);
    }

    public function test_16pf_incompleto_no_aprueba_la_etapa(): void
    {
        [$postulacion, $cupo] = $this->postulacionCon16Pf();

        ResultadoPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'puntaje_bruto' => 20,
            'puntaje_maximo' => 374,
            'umbral_aplicado' => 0,
            'aprobada' => false,
            'valido_psicometrico' => false,
            'motivo_invalidez_psicometrica' => 'BATERIA_INCOMPLETA',
            'calificado_en' => now(),
        ]);

        app(AvanzarEtapaTrasResultados::class)->handle(
            $postulacion->fresh(['etapas.procesoEtapa.etapa']),
            $cupo->procesoEtapa,
        );

        $postulacion->refresh();

        $this->assertSame(
            EstadoEtapa::Reprobada,
            $this->estadoEtapa($postulacion, 'EVALUACION_PSICOLOGICA'),
        );
        $this->assertSame(
            EstadoEtapa::Bloqueada,
            $this->estadoEtapa($postulacion, 'ANALISIS_CV'),
        );
        $this->assertSame(EstadoPostulacion::NoAprobada, $postulacion->estado);
        $this->assertSame(
            'No completó el cuestionario 16PF de la etapa psicológica.',
            $postulacion->motivo_cierre,
        );
    }

    /**
     * @return array{0: Postulacion, 1: ProcesoPrueba}
     */
    private function postulacionCon16Pf(): array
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

        $libro = Prueba::query()->where('codigo', '16PF_FORMA_A')->firstOrFail();
        $cupo = ProcesoPrueba::query()
            ->where('prueba_id', $libro->id)
            ->whereHas('procesoEtapa', fn ($consulta) => $consulta->where('proceso_id', $proceso->id))
            ->firstOrFail();

        AsignacionPrueba::query()->create([
            'postulacion_id' => $postulacion->id,
            'proceso_prueba_id' => $cupo->id,
            'prueba_id' => $libro->id,
        ]);

        return [$postulacion->fresh(['etapas.procesoEtapa.etapa']), $cupo->load('procesoEtapa')];
    }

    private function estadoEtapa(Postulacion $postulacion, string $codigo): EstadoEtapa
    {
        return $postulacion->etapas()
            ->whereHas('procesoEtapa.etapa', fn ($consulta) => $consulta->where('codigo', $codigo))
            ->firstOrFail()
            ->estado;
    }
}
