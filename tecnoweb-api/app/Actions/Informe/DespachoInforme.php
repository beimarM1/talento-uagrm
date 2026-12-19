<?php

namespace App\Actions\Informe;

use App\Enums\EstadoEtapa;
use App\Enums\EstadoPostulacion;
use App\Enums\EstadoProceso;
use App\Enums\TipoProceso;
use App\Models\Postulacion;
use App\Models\Usuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DespachoInforme
{
    private const SIGUIENTE = [
        'PENDIENTE' => 'GENERADO',
        'GENERADO' => 'REVISADO',
        'REVISADO' => 'APROBADO',
        'APROBADO' => 'DESPACHADO',
        'DESPACHADO' => 'RECIBIDO',
    ];

    public function __construct(private ArmarInformePostulacion $armar) {}

    public function finalizada(Postulacion $postulacion): bool
    {
        if ($postulacion->estado === EstadoPostulacion::Retirada || $postulacion->proceso->estado === EstadoProceso::Cancelado) {
            return false;
        }

        $etapas = $postulacion->etapas->keyBy('proceso_etapa_id');
        $entrevista = false;
        foreach ($postulacion->proceso->etapas as $configuracion) {
            if (! $configuracion->activa) {
                continue;
            }
            $estado = $etapas->get($configuracion->id)?->estado;
            if (! in_array($estado, [EstadoEtapa::Aprobada, EstadoEtapa::Reprobada, EstadoEtapa::Omitida], true)) {
                return false;
            }
            if ($configuracion->etapa->codigo === 'ENTREVISTA') {
                $entrevista = $estado !== EstadoEtapa::Omitida;
            }
        }

        return $entrevista;
    }

    /** @return Collection<int, Collection<int, object>> */
    public function historial(Collection $ids): Collection
    {
        return DB::table('talento.historial_informe as h')
            ->join('talento.usuario as u', 'u.id', '=', 'h.usuario_id')
            ->whereIn('h.postulacion_id', $ids)
            ->orderBy('h.id')
            ->get(['h.postulacion_id', 'h.estado', 'h.usuario_id', 'u.correo as responsable', 'h.destinatario_id', 'h.destinatario', 'h.created_at as fecha', 'h.observaciones'])
            ->groupBy('postulacion_id');
    }

    /** @return array<string, mixed>|null */
    public function version(int $id): ?array
    {
        $contenido = DB::table('talento.historial_informe')->where('postulacion_id', $id)
            ->where('estado', 'GENERADO')->value('contenido');

        return $contenido === null ? null : json_decode($contenido, true, flags: JSON_THROW_ON_ERROR);
    }

    public function disponible(Postulacion $postulacion, ?object $ultimo, int $usuarioId): bool
    {
        return $ultimo?->destinatario_id === $usuarioId
            && in_array($ultimo->estado, ['DESPACHADO', 'RECIBIDO'], true)
            && $this->finalizada($postulacion);
    }

    /** @return array<string, mixed> */
    public function consultarEmpresa(int $id, Usuario $usuario): array
    {
        $postulacion = $this->buscar($id);
        abort_unless($postulacion->proceso->solicitud->contacto->persona->usuario_id === $usuario->id, 403);
        $ultimo = $this->historial(collect([$id]))->get($id)?->last();
        abort_unless($this->disponible($postulacion, $ultimo, $usuario->id), 409, 'Informe pendiente de evaluación o despacho.');

        return [...$this->version($id), 'estado_informe' => $ultimo->estado];
    }

    public function registrar(int $id, Usuario $usuario, string $estado, ?string $observaciones = null): void
    {
        DB::transaction(function () use ($id, $usuario, $estado, $observaciones): void {
            $postulacion = $this->buscar($id, true);
            $destinatario = $postulacion->proceso->solicitud->contacto->persona->usuario;
            if ($estado === 'RECIBIDO') {
                abort_unless($usuario->id === $destinatario->id, 403);
            } else {
                $permiso = in_array($estado, ['GENERADO', 'REVISADO'], true) ? 'entrevista.calificar' : 'solicitudes.gestionar';
                abort_unless($usuario->tienePermiso('postulaciones.ver') && $usuario->tienePermiso($permiso), 403);
            }

            $ultimo = $this->historial(collect([$id]))->get($id)?->last();
            $actual = $ultimo?->estado ?? 'PENDIENTE';
            abort_unless((self::SIGUIENTE[$actual] ?? null) === $estado, 409, 'El estado del informe cambió. Actualiza el listado.');
            abort_if($ultimo && $ultimo->destinatario_id !== $destinatario->id, 409, 'El destinatario del informe cambió.');
            abort_unless($this->finalizada($postulacion), 409, 'La evaluación todavía no ha finalizado.');

            $contenido = null;
            if ($estado === 'GENERADO') {
                $postulacion->proceso->unsetRelation('etapas');
                $informe = $this->armar->handle($postulacion);
                $this->validarContenido($informe);
                $contenido = json_encode($informe, JSON_THROW_ON_ERROR);
            }

            DB::table('talento.historial_informe')->insert([
                'postulacion_id' => $id,
                'usuario_id' => $usuario->id,
                'destinatario_id' => $destinatario->id,
                'destinatario' => $destinatario->correo,
                'estado' => $estado,
                'observaciones' => $observaciones,
                'contenido' => $contenido,
            ]);
        });
    }

    private function buscar(int $id, bool $bloquear = false): Postulacion
    {
        return Postulacion::query()->whereHas('proceso', fn ($q) => $q->where('tipo', TipoProceso::Empresa)->whereHas('solicitud'))
            ->with(['proceso.solicitud.contacto.persona.usuario', 'proceso.etapas.etapa', 'etapas'])
            ->when($bloquear, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    /** @param array<string, mixed> $informe */
    private function validarContenido(array $informe): void
    {
        $partes = [
            'personalidad_16pf_completa' => 'personalidad 16PF',
            'habilidades_blandas_completa' => 'habilidades blandas',
            'inteligencia_completa' => 'inteligencia',
            'especificas_completas' => 'habilidades específicas',
            'entrevista_completa' => 'entrevista',
        ];
        foreach ($partes as $clave => $nombre) {
            abort_unless($informe['completitud'][$clave] ?? false, 409, "Falta completar la evaluación de {$nombre}.");
        }

        $tabla = collect($informe['informe_ejecutivo']['tabla_ponderada'] ?? []);
        abort_if($tabla->isEmpty() || $tabla->contains(fn (array $fila): bool => $fila['puntaje_bruto'] === null)
            || ! isset($informe['informe_ejecutivo']['totales']['puntaje_total']), 409, 'Faltan puntajes en el informe ejecutivo.');
    }
}
