<?php

namespace App\Http\Controllers\Api\V1\Evaluador;

use App\Actions\Informe\ArmarInformePostulacion;
use App\Actions\Informe\DespachoInforme;
use App\Enums\TipoProceso;
use App\Http\Controllers\Controller;
use App\Models\Postulacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InformePostulacionController extends Controller
{
    public function index(DespachoInforme $despacho): JsonResponse
    {
        $postulaciones = Postulacion::query()
            ->whereHas('proceso', fn ($q) => $q->where('tipo', TipoProceso::Empresa)->whereHas('solicitud'))
            ->with(['persona', 'proceso.solicitud.contacto.empresa', 'proceso.etapas.etapa', 'etapas'])
            ->orderByDesc('id')->get();
        $historial = $despacho->historial($postulaciones->pluck('id'));

        return response()->json(['data' => $postulaciones->map(function (Postulacion $postulacion) use ($despacho, $historial): array {
            $eventos = $historial->get($postulacion->id, collect());
            $solicitud = $postulacion->proceso->solicitud;

            return [
                'postulacion_id' => $postulacion->id,
                'candidato' => $postulacion->persona->nombre_completo,
                'empresa' => $solicitud->contacto->empresa->razon_social,
                'cargo' => $solicitud->cargo,
                'finalizada' => $despacho->finalizada($postulacion),
                'estado' => $eventos->last()?->estado ?? 'PENDIENTE',
                'historial' => $eventos,
            ];
        })]);
    }

    public function show(int $postulacionId, ArmarInformePostulacion $armar, DespachoInforme $despacho): JsonResponse
    {
        $postulacion = Postulacion::query()->findOrFail($postulacionId);

        return response()->json(['data' => $despacho->version($postulacionId) ?? $armar->handle($postulacion)]);
    }

    public function avanzar(Request $request, int $postulacionId, DespachoInforme $despacho): JsonResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'in:GENERADO,REVISADO,APROBADO,DESPACHADO'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);
        $despacho->registrar($postulacionId, $request->user(), $datos['estado'], $datos['observaciones'] ?? null);

        return response()->json(['data' => ['estado' => $datos['estado']]]);
    }
}
