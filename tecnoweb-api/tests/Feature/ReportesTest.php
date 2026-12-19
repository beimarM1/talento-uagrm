<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        DB::statement('SET TRANSACTION READ ONLY');
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_reportes_y_exportacion_comparten_resultados_y_filtros(): void
    {
        $admin = (new Usuario)->setRelation('rol', new Rol(['codigo' => 'ADMIN']));
        $this->actingAs($admin, 'sanctum');
        $indicadores = $this->getJson(route('admin.estadisticas'))->assertOk()->json('data.seleccion');
        $catalogo = $this->getJson(route('admin.reportes.catalogo'))->assertOk()->assertJsonCount(10, 'data.reportes')->json('data');
        foreach ($catalogo['reportes'] as $reporte) {
            $ruta = route('admin.reportes.show', $reporte['codigo']);
            $pagina = $this->getJson($ruta)->assertOk()->json('data');
            $exportado = $this->getJson($ruta.'?exportar=1')->assertOk()->json('data');
            $this->assertSame($pagina['total'], count($exportado['filas']));
            $this->assertSame($pagina['filas'], array_slice($exportado['filas'], 0, 25));
            if ($reporte['codigo'] === 'REP04') {
                $this->assertSame($indicadores['postulaciones'], array_sum(array_column($exportado['filas'], 'total')));
            }
            if ($reporte['codigo'] === 'REP05') {
                $this->assertSame($indicadores['evaluaciones'], array_sum(array_column($exportado['filas'], 'finalizadas')));
                foreach ($exportado['filas'] as $fila) {
                    $this->assertSame($fila['total'], $fila['pendientes'] + $fila['realizadas_sin_nota'] + $fila['finalizadas']);
                }
            }
            if ($reporte['codigo'] === 'REP09') {
                $this->getJson($ruta.'?fecha_informe=DESPACHO')->assertOk()->assertJsonPath('data.total', $indicadores['despachados']);
            }
            if ($reporte['codigo'] === 'REP08') {
                $this->assertSame($indicadores['seleccionados'], $pagina['total']);
            }
            $filtros = ['desde' => '2099-01-01', 'hasta' => '2099-01-01'];
            foreach ($reporte['filtros'] as $campo) {
                $filtros[$campo] = match ($campo) {
                    'estado_informe' => 'RECIBIDO', 'fecha_informe' => 'DESPACHO', 'estado' => 'APROBADA', 'tipo' => 'TEST', 'cargo' => 'Sistemas', default => 1,
                };
            }
            $this->getJson($ruta.'?'.http_build_query($filtros))->assertOk()->assertJsonPath('data.total', 0);
        }
        $this->getJson($ruta.'?desde=2026-12-31&hasta=2026-01-01')->assertUnprocessable();
        $this->getJson($ruta.'?cargo=Gerente')->assertUnprocessable();
        $this->getJson(route('admin.reportes.show', 'REP99'))->assertNotFound();
    }

    public function test_el_catalogo_y_las_exportaciones_exigen_permiso(): void
    {
        $this->getJson(route('admin.reportes.catalogo'))->assertUnauthorized();
        $usuario = $this->mock(Usuario::class)->makePartial();
        $usuario->shouldReceive('tienePermiso')->andReturnUsing(fn (string $permiso): bool => $permiso === 'estadisticas.ver');
        $this->actingAs($usuario, 'sanctum');
        $this->getJson(route('admin.reportes.catalogo'))->assertOk()->assertJsonCount(5, 'data.reportes');
        $this->getJson(route('admin.reportes.show', 'REP07').'?exportar=1')->assertForbidden();
        $this->getJson(route('admin.reportes.show', 'REP02'))->assertForbidden();
    }
}
