<?php

namespace App\Actions\Reportes;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class ConsultarReporte
{
    private const NOMBRE = "concat_ws(' ', persona.nombres, persona.apellido_paterno, persona.apellido_materno)";

    /** @param array<string, mixed> $filtros */
    public function consulta(string $codigo, array $filtros): Builder
    {
        [$query, $fecha] = match ($codigo) {
            'REP01' => [$this->candidatos(), 'u.created_at'],
            'REP02' => [$this->empresas(), 'empresa.created_at'],
            'REP03' => [$this->convocatorias(), 'cv.fecha_apertura'],
            'REP04' => [$this->postulaciones(), 'p.created_at'],
            'REP05' => [$this->evaluaciones(), 'p.created_at'],
            'REP06' => [$this->resultados(), 'r.calificado_en'],
            'REP07', 'REP08' => [$this->ranking($codigo === 'REP08'), 'rr.publicado_en'],
            'REP09' => [$this->informes(), ($filtros['fecha_informe'] ?? '') === 'DESPACHO' ? 'h.despacho' : 'p.created_at'],
            'REP10' => [$this->actividad(), 'created_at'],
        };

        foreach (['facultad_id' => 'c.facultad_id', 'carrera_id' => 'c.id', 'empresa_id' => 'empresa.id',
            'proceso_id' => 'pr.id', 'estado' => 'p.estado', 'tipo' => 'instrumento.tipo', 'prueba_id' => 'instrumento.id'] as $filtro => $columna) {
            if (isset($filtros[$filtro])) {
                $query->where($columna, $filtros[$filtro]);
            }
        }
        if (($filtros['fecha_informe'] ?? '') === 'DESPACHO') {
            $query->whereNotNull('h.despacho');
        }
        if (isset($filtros['estado_informe'])) {
            $query->whereRaw("coalesce(h.estado, 'PENDIENTE') = ?", [$filtros['estado_informe']]);
        }
        if (isset($filtros['cargo'])) {
            $query->where('s.cargo', 'ilike', '%'.addcslashes($filtros['cargo'], '%_\\').'%');
        }
        foreach (['desde', 'hasta'] as $limite) {
            if (! isset($filtros[$limite])) {
                continue;
            }
            $dia = CarbonImmutable::parse($filtros[$limite], config('app.zona_horaria_negocio'))->startOfDay();
            if ($limite === 'hasta') {
                $dia = $dia->addDay();
            }
            $query->where($fecha, $limite === 'desde' ? '>=' : '<', $codigo === 'REP03' ? $dia->toDateString() : $dia->toIso8601String());
        }

        return $query;
    }

    private function candidatos(): Builder
    {
        return DB::table('talento.usuario as u')
            ->join('talento.rol as rol', 'rol.id', 'u.rol_id')
            ->join('talento.persona as persona', 'persona.usuario_id', 'u.id')
            ->leftJoin('talento.egresado as e', 'e.persona_id', 'persona.id')
            ->leftJoin('talento.carrera as c', 'c.id', 'e.carrera_id')
            ->leftJoin('talento.facultad as f', 'f.id', 'c.facultad_id')
            ->whereIn('rol.codigo', ['EGRESADO', 'CANDIDATO_EXTERNO'])
            ->selectRaw(self::NOMBRE.' as candidato, rol.codigo as perfil')
            ->selectRaw("string_agg(distinct f.nombre, ', ' order by f.nombre) as facultad, string_agg(distinct c.nombre, ', ' order by c.nombre) as carrera")
            ->selectRaw('timezone(?, u.created_at)::date as registro', [config('app.zona_horaria_negocio')])
            ->groupBy('u.id', 'persona.id', 'rol.codigo')->orderByDesc('u.id');
    }

    private function empresas(): Builder
    {
        return DB::table('talento.empresa as empresa')
            ->leftJoin('talento.contacto_empresa as ce', 'ce.empresa_id', 'empresa.id')
            ->leftJoin('talento.solicitud_empresa as s', 's.contacto_id', 'ce.id')
            ->select('empresa.razon_social as empresa', 'empresa.estado')
            ->selectRaw('timezone(?, empresa.created_at)::date as registro', [config('app.zona_horaria_negocio')])
            ->selectRaw("count(s.proceso_id) as solicitudes, string_agg(distinct s.cargo, ', ' order by s.cargo) as cargos")
            ->groupBy('empresa.id')->orderByDesc('empresa.id');
    }

    private function convocatorias(): Builder
    {
        $hoy = CarbonImmutable::today(config('app.zona_horaria_negocio'))->toDateString();

        return DB::table('talento.convocatoria_talento as cv')
            ->join('talento.proceso as pr', 'pr.id', 'cv.proceso_id')
            ->join('talento.carrera as c', 'c.id', 'cv.carrera_id')
            ->join('talento.facultad as f', 'f.id', 'c.facultad_id')
            ->select('pr.codigo', 'pr.nombre as convocatoria', 'f.nombre as facultad', 'c.nombre as carrera', 'cv.fecha_apertura as apertura', 'cv.fecha_cierre as cierre')
            ->selectRaw("CASE WHEN pr.estado = 'CANCELADO' THEN 'CANCELADA'
                WHEN pr.estado IN ('CERRADO','INFORME_EMITIDO') OR (pr.estado = 'ABIERTO' AND cv.fecha_cierre < ?) THEN 'FINALIZADA'
                WHEN pr.estado = 'ABIERTO' AND cv.fecha_apertura <= ? THEN 'VIGENTE'
                WHEN pr.estado = 'ABIERTO' THEN 'PROGRAMADA' ELSE pr.estado END as estado", [$hoy, $hoy])
            ->orderByDesc('pr.id');
    }

    private function procesos(bool $incluirVacios = false): Builder
    {
        $procesos = DB::table('talento.proceso as pr');
        if ($incluirVacios) {
            $procesos->leftJoin('talento.postulacion as p', 'pr.id', 'p.proceso_id')
                ->where(fn (Builder $q) => $q->whereNotNull('p.id')->orWhereNotNull('cv.proceso_id'));
        } else {
            $procesos->join('talento.postulacion as p', 'pr.id', 'p.proceso_id');
        }

        return $procesos
            ->leftJoin('talento.convocatoria_talento as cv', 'cv.proceso_id', 'pr.id')
            ->leftJoin('talento.solicitud_empresa as s', 's.proceso_id', 'pr.id')
            ->leftJoin('talento.contacto_empresa as ce', 'ce.id', 's.contacto_id')
            ->leftJoin('talento.empresa as empresa', 'empresa.id', 'ce.empresa_id')
            ->leftJoin('talento.carrera as c', 'c.id', DB::raw('coalesce(cv.carrera_id, s.carrera_id)'));
    }

    private function postulaciones(): Builder
    {
        return $this->procesos(incluirVacios: true)->select('pr.codigo', 'pr.nombre as proceso', 'empresa.razon_social as empresa', 's.cargo')
            ->selectRaw("count(p.id) as total,
                count(*) filter (where p.estado = 'INSCRITA') as inscritas,
                count(*) filter (where p.estado = 'EN_PROCESO') as en_proceso,
                count(*) filter (where p.estado = 'APROBADA') as aprobadas,
                count(*) filter (where p.estado = 'NO_APROBADA') as no_aprobadas,
                count(*) filter (where p.estado = 'RETIRADA') as retiradas")
            ->groupBy('pr.id', 'empresa.id', 's.proceso_id')->orderByDesc('pr.id');
    }

    private function instrumentos(): Builder
    {
        return $this->procesos()
            ->join('talento.proceso_etapa as pe', 'pe.proceso_id', 'pr.id')
            ->join('talento.proceso_prueba as pp', 'pp.proceso_etapa_id', 'pe.id')
            ->leftJoin('talento.asignacion_prueba as a', fn (JoinClause $j) => $j->on('a.postulacion_id', 'p.id')->on('a.proceso_prueba_id', 'pp.id'))
            ->join('talento.prueba as instrumento', 'instrumento.id', DB::raw('coalesce(a.prueba_id, pp.prueba_id)'))
            ->leftJoin('talento.resultado_prueba as r', fn (JoinClause $j) => $j->on('r.postulacion_id', 'p.id')->on('r.proceso_prueba_id', 'pp.id'))
            ->select('instrumento.nombre as instrumento', 'instrumento.tipo')
            ->groupBy('instrumento.id')->orderBy('instrumento.nombre')->orderBy('instrumento.id');
    }

    private function evaluaciones(): Builder
    {
        $realizada = "exists (select 1 from talento.intento_prueba i where i.postulacion_id = p.id
            and i.proceso_prueba_id = pp.id and i.estado = 'FINALIZADO')";

        return $this->instrumentos()
            ->where('pe.activa', true)
            ->where(fn (Builder $q) => $q->whereNotNull('r.id')->orWhereIn('p.estado', ['INSCRITA', 'EN_PROCESO'])->orWhereRaw($realizada))
            ->selectRaw("count(*) as total, count(*) filter (where r.id is null and not {$realizada}) as pendientes,
                count(*) filter (where r.id is null and {$realizada}) as realizadas_sin_nota,
                count(r.id) as finalizadas");
    }

    private function resultados(): Builder
    {
        return $this->instrumentos()->whereNotNull('r.id')
            ->selectRaw('count(*) as resultados, round(avg(r.puntaje_normalizado), 2)::float as promedio,
                min(r.puntaje_normalizado)::float as minimo, max(r.puntaje_normalizado)::float as maximo,
                count(*) filter (where r.aprobada) as aprobadas');
    }

    private function ranking(bool $seleccionados): Builder
    {
        return $this->procesos()->join('talento.persona as persona', 'persona.id', 'p.persona_id')
            ->join('talento.ranking_resultado as rr', 'rr.postulacion_id', 'p.id')
            ->where('rr.visible', true)->whereNotNull('rr.publicado_en')
            ->when($seleccionados, fn (Builder $q) => $q->where('p.estado', 'APROBADA'))
            ->select('pr.codigo', 'pr.nombre as proceso', 'rr.posicion', 'p.codigo as postulacion')
            ->selectRaw(self::NOMBRE." as candidato, rr.puntaje_total::float as puntaje,
                case when p.estado = 'APROBADA' then 'Seleccionado' else 'Reserva' end as resultado")
            ->selectRaw('timezone(?, rr.publicado_en)::date as publicacion', [config('app.zona_horaria_negocio')])
            ->orderByDesc('pr.id')->orderBy('rr.posicion');
    }

    private function informes(): Builder
    {
        $historial = DB::table('talento.historial_informe')
            ->select('postulacion_id')
            ->selectRaw("(array_agg(estado order by id desc))[1] as estado,
                max(created_at) filter (where estado = 'DESPACHADO') as despacho,
                max(created_at) filter (where estado = 'RECIBIDO') as recepcion")
            ->groupBy('postulacion_id');

        return $this->procesos()->join('talento.persona as persona', 'persona.id', 'p.persona_id')
            ->whereNotNull('s.proceso_id')
            ->leftJoinSub($historial, 'h', 'h.postulacion_id', 'p.id')
            ->select('empresa.razon_social as empresa', 's.cargo', 'p.codigo as postulacion')
            ->selectRaw(self::NOMBRE." as candidato, coalesce(h.estado, 'PENDIENTE') as estado")
            ->selectRaw('timezone(?, h.despacho)::date as despacho, timezone(?, h.recepcion)::date as recepcion',
                array_fill(0, 2, config('app.zona_horaria_negocio')))
            ->orderByDesc('p.id');
    }

    private function actividad(): Builder
    {
        return DB::table('talento.evento_acceso')
            ->selectRaw('timezone(?, created_at)::date as fecha', [config('app.zona_horaria_negocio')])
            ->selectRaw("count(*) filter (where tipo = 'VISITA') as visitas,
                count(*) filter (where tipo = 'LOGIN_EXITOSO') as accesos_exitosos,
                count(*) filter (where tipo = 'LOGIN_FALLIDO') as accesos_fallidos")
            ->groupBy('fecha')->orderByDesc('fecha');
    }
}
