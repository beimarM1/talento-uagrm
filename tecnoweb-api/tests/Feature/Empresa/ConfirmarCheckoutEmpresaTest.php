<?php

namespace Tests\Feature\Empresa;

use App\Enums\EstadoProceso;
use App\Models\Carrera;
use App\Models\DimensionEvaluada;
use App\Models\PagoProceso;
use App\Models\Proceso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

class ConfirmarCheckoutEmpresaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
        parent::tearDown();
    }

    public function test_sesion_completa_sin_pago_no_confirma_el_checkout(): void
    {
        [$token, $proceso] = $this->solicitudPendienteDePago();
        $this->simularSesionStripe($proceso->id, 'complete', 'unpaid');

        $this->withToken($token)
            ->postJson(route('empresa.solicitudes.confirmar-checkout', $proceso), [
                'session_id' => 'cs_test_incompleta',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['session_id']);

        $this->assertSame(EstadoProceso::PendientePago, $proceso->fresh()->estado);
        $this->assertNotSame('COMPLETADO', PagoProceso::query()->where('proceso_id', $proceso->id)->value('estado'));
    }

    public function test_sesion_pagada_confirma_el_checkout(): void
    {
        [$token, $proceso] = $this->solicitudPendienteDePago();
        $this->simularSesionStripe($proceso->id, 'complete', 'paid');

        $this->withToken($token)
            ->postJson(route('empresa.solicitudes.confirmar-checkout', $proceso), [
                'session_id' => 'cs_test_pagada',
            ])
            ->assertOk()
            ->assertJsonPath('data.estado', EstadoProceso::EnCurso->value);

        $this->assertSame(EstadoProceso::EnCurso, $proceso->fresh()->estado);
        $this->assertSame('COMPLETADO', PagoProceso::query()->where('proceso_id', $proceso->id)->value('estado'));
    }

    /**
     * @return array{0: string, 1: Proceso}
     */
    private function solicitudPendienteDePago(): array
    {
        config(['stripe.secret' => 'sk_test_checkout', 'stripe.simular_sin_clave' => false]);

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

        $proceso = Proceso::query()->findOrFail($registro->json('data.proceso_id'));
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

        $this->withToken($token)
            ->postJson(route('empresa.solicitudes.candidatos', $proceso), [
                'candidatos' => [[
                    'nombres' => 'Diego',
                    'apellido_paterno' => 'Rojas',
                    'ci_numero' => '888222',
                    'fecha_nacimiento' => '1998-01-15',
                    'correo' => 'diego.rojas@externo.test',
                ]],
            ])
            ->assertCreated();

        return [$token, $proceso->fresh()];
    }

    private function simularSesionStripe(int $procesoId, string $status, string $paymentStatus): void
    {
        ApiRequestor::setHttpClient(new class($procesoId, $status, $paymentStatus) implements ClientInterface
        {
            public function __construct(
                private int $procesoId,
                private string $status,
                private string $paymentStatus,
            ) {}

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode([
                    'id' => 'cs_test_'.$this->paymentStatus,
                    'object' => 'checkout.session',
                    'status' => $this->status,
                    'payment_status' => $this->paymentStatus,
                    'payment_intent' => 'pi_test_checkout',
                    'client_reference_id' => (string) $this->procesoId,
                    'metadata' => ['proceso_id' => (string) $this->procesoId],
                ], JSON_THROW_ON_ERROR), 200, []];
            }
        });
    }
}
