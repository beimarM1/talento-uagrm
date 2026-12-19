<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Reportes\ConsultarReporte;
use App\Enums\EstadoPostulacion;
use App\Enums\TipoPrueba;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    private const ESTADOS_INFORME = ['PENDIENTE', 'GENERADO', 'REVISADO', 'APROBADO', 'DESPACHADO', 'RECIBIDO'];

    private const PROCESO = ['facultad_id', 'carrera_id', 'proceso_id', 'empresa_id', 'cargo', 'estado'];

    private const REPORTES = [
        'REP01' => ['Candidatos registrados', 'Registro del usuario', ['facultad_id', 'carrera_id'], 'postulaciones.ver'],
        'REP02' => ['Empresas registradas', 'Registro de la empresa', ['empresa_id', 'cargo'], 'solicitudes.gestionar'],
        'REP03' => ['Convocatorias', 'Apertura de la convocatoria', ['facultad_id', 'carrera_id', 'proceso_id'], null],
        'REP04' => ['Postulaciones por proceso', 'Registro de la postulación', self::PROCESO, null],
        'REP05' => ['Evaluaciones', 'Registro de la postulación', [...self::PROCESO, 'tipo', 'prueba_id'], null],
        'REP06' => ['Resultados por instrumento', 'Calificación', [...self::PROCESO, 'tipo', 'prueba_id'], null],
        'REP07' => ['Ranking publicado', 'Publicación del ranking', self::PROCESO, 'postulaciones.ver'],
        'REP08' => ['Candidatos seleccionados', 'Publicación del ranking', self::PROCESO, 'postulaciones.ver'],
        'REP09' => ['Informes de empresa', 'Registro de la postulación', [...self::PROCESO, 'estado_informe', 'fecha_informe'], 'postulaciones.ver'],
        'REP10' => ['Actividad del sistema', 'Visita o acceso', [], null],
    ];

    public function catalogo(Request $request): JsonResponse
    {
        $reportes = [];
        foreach (self::REPORTES as $codigo => [$nombre, $fecha, $filtros, $permiso]) {
            if ($this->permitido($request->user(), $permiso)) {
                $reportes[] = compact('codigo', 'nombre', 'fecha', 'filtros');
            }
        }

        return response()->json(['data' => [
            'reportes' => $reportes,
            'facultad_id' => DB::table('talento.facultad')->orderBy('nombre')->get(['id', 'nombre']),
            'carrera_id' => DB::table('talento.carrera')->orderBy('nombre')->get(['id', 'nombre', 'facultad_id']),
            'empresa_id' => DB::table('talento.empresa')->orderBy('razon_social')->get(['id', 'razon_social as nombre']),
            'proceso_id' => DB::table('talento.proceso')->orderByDesc('id')->get(['id', 'tipo', DB::raw("concat(codigo, ' · ', nombre) as nombre")]),
            'prueba_id' => DB::table('talento.prueba')->orderBy('nombre')->get(['id', 'nombre', 'tipo']),
            'estado_informe' => self::ESTADOS_INFORME,
            'fecha_informe' => ['POSTULACION', 'DESPACHO'],
            'estado' => array_column(EstadoPostulacion::cases(), 'value'),
            'tipo' => array_column(TipoPrueba::cases(), 'value'),
        ]]);
    }

    public function show(Request $request, string $codigo, ConsultarReporte $reportes): JsonResponse
    {
        abort_unless(isset(self::REPORTES[$codigo]), 404);
        [, , $permitidos, $permiso] = self::REPORTES[$codigo];
        abort_unless($this->permitido($request->user(), $permiso), 403);

        $reglas = [
            'desde' => ['sometimes', 'date_format:Y-m-d'],
            'hasta' => ['sometimes', 'date_format:Y-m-d', ...($request->has('desde') ? ['after_or_equal:desde'] : [])],
            'pagina' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'exportar' => ['sometimes', 'boolean'],
        ];
        foreach (self::PROCESO as $campo) {
            $reglas[$campo] = ['sometimes', 'integer', 'min:1'];
        }
        $reglas['prueba_id'] = ['sometimes', 'integer', 'min:1'];
        $reglas['estado'] = ['sometimes', Rule::enum(EstadoPostulacion::class)];
        $reglas['tipo'] = ['sometimes', Rule::enum(TipoPrueba::class)];
        $reglas['estado_informe'] = ['sometimes', Rule::in(self::ESTADOS_INFORME)];
        $reglas['fecha_informe'] = ['sometimes', 'in:POSTULACION,DESPACHO'];
        $reglas['cargo'] = ['sometimes', 'string', 'max:150'];
        $filtros = $request->validate($reglas);
        abort_if(array_diff(array_keys($request->all()), ['desde', 'hasta', 'pagina', 'exportar', ...$permitidos]) !== [], 422, 'Hay filtros que no corresponden al reporte.');

        $query = $reportes->consulta($codigo, $filtros);
        if ($request->boolean('exportar')) {
            $filas = $query->get();
            $total = $filas->count();
        } else {
            $pagina = $query->paginate(25, ['*'], 'pagina', (int) ($filtros['pagina'] ?? 1));
            $filas = $pagina->items();
            $total = $pagina->total();
        }

        return response()->json(['data' => ['filas' => $filas, 'total' => $total, 'paginas' => (int) ceil($total / 25)]])
            ->header('Cache-Control', 'no-store');
    }

    private function permitido(Usuario $usuario, ?string $permiso): bool
    {
        return $permiso === null || $usuario->tienePermiso($permiso);
    }
}
