<?php

namespace Tests\Feature\Empresa;

use App\Actions\Informe\ArmarInformePostulacion;
use App\Enums\CodigoRol;
use App\Enums\EstadoProceso;
use App\Models\AsignacionPrueba;
use App\Models\Carrera;
use App\Models\DimensionEvaluada;
use App\Models\Proceso;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolicitudEmpresaTest extends TestCase
{
    use RefreshDatabase;

    public function test_flujo_empresa_pago_y_candidatos(): void
    {
        config(['stripe.secret' => null, 'stripe.simular_sin_clave' => true]);

        $carrera = Carrera::factory()->create(['nombre' => 'Ingeniería de Sistemas']);
        $niveles = DimensionEvaluada::query()
            ->whereIn('tipo', ['PERSONALIDAD', 'HABILIDAD_BLANDA'])
            ->pluck('id')
            ->map(fn ($id) => ['dimension_id' => $id, 'valor_ideal' => 7])
            ->all();

        $registro = $this->postJson(route('empresa.registro'), [
            'razon_social' => 'Norte Industrial',
            'nit' => '123456789',
            'correo_empresa' => 'oficina@norte.test',
            'telefono' => '70000000',
            'nombres' => 'Laura',
            'apellido_paterno' => 'Mendez',
            'ci_numero' => '555111',
            'ci_expedido' => 'LP',
            'fecha_nacimiento' => '1990-04-02',
            'correo_contacto' => 'laura@norte.test',
            'password' => 'Norte1234',
            'password_confirmation' => 'Norte1234',
        ])->assertCreated();

        $this->assertSame('EMPRESA', $registro->json('data.usuario.rol.codigo'));
        $procesoId = $registro->json('data.proceso_id');
        $this->assertNotNull($procesoId);

        $proceso = Proceso::query()->findOrFail($procesoId);
        $this->assertSame(EstadoProceso::PendientePago, $proceso->estado);

        $contacto = Usuario::query()->where('correo', 'laura@norte.test')->firstOrFail();
        $token = $registro->json('data.token');

        $this->withToken($token)
            ->postJson(route('empresa.solicitudes.datos', $proceso), [
                'cargo' => 'Analista de sistemas',
                'area' => 'Tecnología',
                'vacantes' => 2,
                'descripcion_funciones' => 'Apoyar la operación de los sistemas internos.',
                'carrera_id' => $carrera->id,
                'niveles' => $niveles,
            ])
            ->assertOk();

        $candidatos = $this->withToken($token)
            ->postJson(route('empresa.solicitudes.candidatos', $proceso), [
                'candidatos' => [[
                    'nombres' => 'Diego',
                    'apellido_paterno' => 'Rojas',
                    'ci_numero' => '888222',
                    'fecha_nacimiento' => '1998-01-15',
                    'correo' => 'diego.rojas@externo.test',
                ]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.pendiente_pago', true);

        $this->assertSame(EstadoProceso::PendientePago, $proceso->fresh()->estado);

        $this->withToken($token)
            ->postJson(route('empresa.solicitudes.simular-pago', $proceso))
            ->assertOk();

        $this->assertSame(EstadoProceso::EnCurso, $proceso->fresh()->estado);

        $resumen = $this->withToken($token)
            ->getJson(route('empresa.solicitudes.index'))
            ->assertOk()
            ->json('data.0');

        $clave = $resumen['accesos'][0]['clave_temporal'];
        $postulacionId = $resumen['accesos'][0]['postulacion_id'];
        $this->assertNotEmpty($clave);

        $this->postJson(route('auth.login'), [
            'correo' => 'diego.rojas@externo.test',
            'password' => $clave,
        ])->assertOk();

        $asignadas = AsignacionPrueba::query()->with('prueba')->where('postulacion_id', $postulacionId)->get();
        $this->assertGreaterThanOrEqual(1, $asignadas->count());

        $this->withToken($token)
            ->getJson(route('empresa.solicitudes.index'))
            ->assertOk()
            ->assertJsonPath('data.0.accesos.0.correo', 'diego.rojas@externo.test');

        $informe = route('empresa.postulaciones.informe', $postulacionId);
        $recibir = route('empresa.informes.recibir', $postulacionId);
        $avanzar = route('evaluador.informes.avanzar', $postulacionId);
        $listado = route('evaluador.informes.index');
        $admin = Usuario::factory()->conRol(CodigoRol::Admin)->create();
        $this->seed(PermisoSeeder::class);
        $ayudante = Usuario::factory()->conRol(CodigoRol::Ayudante)->create();
        $otra = Usuario::factory()->conRol(CodigoRol::Empresa)->create();
        $this->actingAs($contacto, 'sanctum')->getJson($informe)->assertConflict()->assertJsonMissingPath('data');
        $this->postJson($recibir)->assertConflict();
        $this->getJson($listado)->assertForbidden();
        $this->postJson($avanzar, ['estado' => 'GENERADO'])->assertForbidden();

        $this->actingAs($admin, 'sanctum')->getJson($listado)->assertOk()
            ->assertJsonPath('data.0.estado', 'PENDIENTE')->assertJsonPath('data.0.finalizada', false);
        $this->postJson($avanzar, ['estado' => 'GENERADO'])->assertConflict();
        $proceso->postulaciones()->firstOrFail()->etapas()->update(['estado' => 'APROBADA', 'finalizada_en' => now()]);
        $this->postJson($avanzar, ['estado' => 'GENERADO'])->assertConflict();
        $this->postJson($avanzar, ['estado' => 'DESPACHADO'])->assertConflict();

        $this->mock(ArmarInformePostulacion::class)->shouldReceive('handle')->once()->andReturn([
            'postulacion_id' => $postulacionId,
            'completitud' => array_fill_keys(['personalidad_16pf_completa', 'habilidades_blandas_completa', 'inteligencia_completa', 'especificas_completas', 'entrevista_completa'], true),
            'informe_ejecutivo' => ['tabla_ponderada' => [['puntaje_bruto' => 80]], 'totales' => ['puntaje_total' => 80]],
        ]);
        $this->actingAs($ayudante, 'sanctum')->postJson($avanzar, ['estado' => 'GENERADO'])->assertOk();
        $this->getJson(route('evaluador.postulaciones.informe', $postulacionId))->assertOk()->assertJsonPath('data.informe_ejecutivo.totales.puntaje_total', 80);
        $this->postJson($avanzar, ['estado' => 'APROBADO'])->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson($avanzar, ['estado' => 'APROBADO'])->assertConflict();
        $this->actingAs($ayudante, 'sanctum')->postJson($avanzar, ['estado' => 'REVISADO', 'observaciones' => 'Revisión interna'])->assertOk();
        $this->postJson($avanzar, ['estado' => 'APROBADO'])->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson($avanzar, ['estado' => 'APROBADO'])->assertOk();
        $this->actingAs($contacto, 'sanctum')->getJson($informe)->assertConflict();
        $this->actingAs($admin, 'sanctum')->postJson($avanzar, ['estado' => 'DESPACHADO'])->assertOk();
        $this->postJson($avanzar, ['estado' => 'DESPACHADO'])->assertConflict();
        $this->postJson($avanzar, ['estado' => 'RECIBIDO'])->assertUnprocessable();

        $this->actingAs($otra, 'sanctum')->getJson($informe)->assertForbidden();
        $this->postJson($recibir)->assertForbidden();
        $this->actingAs($contacto, 'sanctum')->getJson(route('empresa.solicitudes.index'))
            ->assertOk()->assertJsonPath('data.0.accesos.0.estado_informe', 'DESPACHADO');
        $this->getJson($informe)->assertOk()->assertJsonPath('data.informe_ejecutivo.totales.puntaje_total', 80)
            ->assertJsonMissingPath('data.historial');
        $this->postJson($recibir)->assertOk();
        $this->postJson($recibir)->assertConflict();
        $this->getJson($informe)->assertOk()->assertJsonPath('data.estado_informe', 'RECIBIDO');
        $this->actingAs($admin, 'sanctum')->getJson($listado)->assertOk()
            ->assertJsonCount(5, 'data.0.historial')
            ->assertJsonPath('data.0.historial.1.observaciones', 'Revisión interna')
            ->assertJsonPath('data.0.historial.4.usuario_id', $contacto->id);
    }
}
