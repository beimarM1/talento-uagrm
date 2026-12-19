<?php

namespace App\Http\Controllers\Api\V1\Empresa;

use App\Actions\Empresa\CrearSolicitudEmpresa;
use App\Actions\Empresa\DescartarBorradorEmpresa;
use App\Actions\Empresa\PresentarSolicitudEmpresa;
use App\Actions\Informe\DespachoInforme;
use App\Http\Controllers\Controller;
use App\Models\Proceso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PanelEmpresaController extends Controller
{
    public function index(Request $request, PresentarSolicitudEmpresa $presentar): JsonResponse
    {
        $procesos = $this->procesosDe($request);

        return response()->json([
            'data' => $procesos->map(fn (Proceso $proceso) => $presentar->handle($proceso, in_array($proceso->estado->value, ['EN_CURSO', 'EN_EVALUACION', 'CERRADO', 'INFORME_EMITIDO'], true)))->values(),
        ]);
    }

    public function store(Request $request, CrearSolicitudEmpresa $crear): JsonResponse
    {
        $proceso = $crear->handle($request->user());

        return response()->json([
            'data' => [
                'proceso_id' => $proceso->id,
                'estado' => $proceso->estado->value,
            ],
        ], 201);
    }

    public function show(Request $request, Proceso $proceso, PresentarSolicitudEmpresa $presentar): JsonResponse
    {
        $this->autorizar($request, $proceso);

        return response()->json([
            'data' => $presentar->handle($proceso, in_array($proceso->estado->value, ['EN_CURSO', 'EN_EVALUACION', 'CERRADO', 'INFORME_EMITIDO'], true)),
        ]);
    }

    public function destroy(Request $request, Proceso $proceso, DescartarBorradorEmpresa $descartar): JsonResponse
    {
        $this->autorizar($request, $proceso);
        $descartar->handle($proceso);

        return response()->json(['data' => ['ok' => true]]);
    }

    public function informe(Request $request, int $postulacionId, DespachoInforme $despacho): JsonResponse
    {
        return response()->json(['data' => $despacho->consultarEmpresa($postulacionId, $request->user())]);
    }

    public function recibir(Request $request, int $postulacionId, DespachoInforme $despacho): JsonResponse
    {
        $despacho->registrar($postulacionId, $request->user(), 'RECIBIDO');

        return response()->json(['data' => ['estado' => 'RECIBIDO']]);
    }

    /**
     * @return Collection<int, Proceso>
     */
    private function procesosDe(Request $request)
    {
        return Proceso::query()
            ->where('tipo', 'EMPRESA')
            ->whereHas('solicitud.contacto.persona', fn ($persona) => $persona->where('usuario_id', $request->user()->id))
            ->orderByDesc('id')
            ->get();
    }

    private function autorizar(Request $request, Proceso $proceso): void
    {
        $dueno = Proceso::query()
            ->whereKey($proceso->id)
            ->where('tipo', 'EMPRESA')
            ->whereHas('solicitud.contacto.persona', fn ($q) => $q->where('usuario_id', $request->user()->id))
            ->exists();
        abort_unless($dueno, 403);
    }
}
