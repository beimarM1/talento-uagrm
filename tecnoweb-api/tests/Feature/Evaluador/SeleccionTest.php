<?php

namespace Tests\Feature\Evaluador;

use App\Enums\CodigoRol;
use App\Enums\EstadoEtapa;
use App\Models\Carrera;
use App\Models\Facultad;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeleccionTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_convocatoria_nueva_suma_cien_y_el_ayudante_solo_consulta(): void
    {
        $this->seed(PermisoSeeder::class);
        $admin = Usuario::factory()->conRol(CodigoRol::Admin)->create();
        $ayudante = Usuario::factory()->conRol(CodigoRol::Ayudante)->create();
        $carrera = Carrera::factory()->for(Facultad::factory())->create();
        $id = $this->actingAs($admin, 'sanctum')->postJson(route('admin.convocatorias.store'), [
            'carrera_id' => $carrera->id,
            'gestion' => 2026,
            'fecha_apertura' => '2026-01-01',
        ])->assertCreated()->json('data.proceso_id');

        $this->actingAs($ayudante, 'sanctum')->getJson(route('evaluador.procesos.ranking', $id))
            ->assertOk()->assertJsonPath('data.bloqueo', 'No hay postulaciones activas.');
        $this->postJson(route('evaluador.procesos.adjudicar', $id))->assertForbidden();
    }

    public function test_matriz_permisos_pendientes_y_publicacion_definitiva(): void
    {
        $admin = Usuario::factory()->conRol(CodigoRol::Admin)->create();
        $carrera = Carrera::factory()->for(Facultad::factory()->state(['ppa_minimo' => '51.00']))->create();
        $proceso = $this->crearConvocatoria($carrera);
        $proceso->update(['top_n' => 1]);
        $ranking = route('evaluador.procesos.ranking', $proceso);
        $adjudicar = route('evaluador.procesos.adjudicar', $proceso);
        $usuarios = [$this->crearEgresado($carrera), $this->crearEgresado($carrera)];
        foreach ($usuarios as $usuario) {
            $this->actingAs($usuario, 'sanctum')->postJson(route('egresado.postulaciones.store'), ['proceso_id' => $proceso->id])->assertCreated();
        }
        $filas = $proceso->postulaciones()->orderBy('id')->get();
        $propio = '/api/v1/postulaciones/'.$filas[1]->id.'/resultado-final';
        $this->getJson($ranking)->assertForbidden();
        $this->postJson($adjudicar)->assertForbidden();
        $this->getJson($propio)->assertOk()->assertJsonPath('data.visible', false)->assertJsonMissingPath('data.puntaje_total');
        $this->getJson('/api/v1/postulaciones/'.$filas[0]->id.'/resultado-final')->assertForbidden();

        $this->actingAs($admin, 'sanctum')->postJson($adjudicar)->assertUnprocessable();
        $pruebas = $proceso->etapas()->with('pruebas')->get()->flatMap->pruebas;
        $pruebas->first()->update(['peso' => 40]);
        $this->getJson($ranking)->assertOk()->assertJsonPath('data.candidatos.0.resultado', 'Pendiente')
            ->assertJsonPath('data.candidatos.0.puntaje_total', null);
        $this->postJson($adjudicar)->assertUnprocessable();
        $this->assertSame(0, $proceso->rankings()->count());

        foreach ($filas as $fila) {
            $fila->etapas()->whereHas('procesoEtapa.etapa', fn ($q) => $q->where('codigo', 'SELECCION'))->update(['estado' => EstadoEtapa::Pendiente]);
            foreach ($pruebas->skip(1) as $prueba) {
                $fila->resultados()->create(['proceso_prueba_id' => $prueba->id, 'puntaje_bruto' => 8, 'puntaje_maximo' => 10, 'aprobada' => true]);
            }
        }
        $this->getJson($ranking)->assertOk()->assertJsonCount(4, 'data.candidatos.0.desglose')
            ->assertJsonPath('data.candidatos.0.postulacion_id', $filas[0]->id)
            ->assertJsonPath('data.candidatos.0.puntaje_total', 76)
            ->assertJsonPath('data.candidatos.1.es_top', false);
        $this->postJson($adjudicar, ['postulaciones_adjudicadas' => $filas->modelKeys()])->assertUnprocessable();
        $this->postJson($adjudicar, ['postulaciones_adjudicadas' => [$filas[1]->id]])->assertUnprocessable();
        $this->postJson($adjudicar)->assertOk()->assertJsonPath('data.adjudicados_count', 1);
        $this->postJson($adjudicar)->assertConflict();
        $pruebas->first()->update(['peso' => 10]);
        $this->getJson($ranking)->assertOk()->assertJsonPath('data.publicado', true)
            ->assertJsonPath('data.candidatos.0.desglose.0.peso', 40);
        $this->actingAs($usuarios[1], 'sanctum')->getJson($propio)->assertOk()
            ->assertJsonPath('data.posicion', 2)->assertJsonPath('data.es_adjudicado', false);
    }
}
