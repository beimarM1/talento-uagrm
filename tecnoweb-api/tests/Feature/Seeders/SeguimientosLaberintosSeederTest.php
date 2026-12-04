<?php

namespace Tests\Feature\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasSeguimientosLaberintosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguimientosLaberintosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_cincuenta_items_con_laminas_seguimientos_y_laberintos(): void
    {
        $this->seed(BancoPreguntasSeguimientosLaberintosSeeder::class);

        $prueba = Prueba::query()->where('codigo', 'TEST_LABERINTOS_VISOESPACIAL')->firstOrFail();
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(50, $preguntas);
        $this->assertSame(1500, $prueba->tiempo_limite_seg);

        foreach ($preguntas as $pregunta) {
            $this->assertNotNull($pregunta->imagen_archivo_id);
            $correctas = $pregunta->opciones->filter(fn ($o): bool => (float) $o->puntaje === 1.0);
            $this->assertCount(1, $correctas);
        }

        $this->assertCount(8, $preguntas->get(0)->opciones);
        $this->assertCount(5, $preguntas->get(48)->opciones);
        $this->assertCount(4, $preguntas->get(49)->opciones);

        $claves = [];
        foreach ($preguntas as $pregunta) {
            $claves[$pregunta->orden] = $pregunta->opciones->first(
                fn ($o) => (float) $o->puntaje === 1.0,
            )?->etiqueta;
        }

        $this->assertSame('D', $claves[1]);
        $this->assertSame('G', $claves[40]);
        $this->assertSame('E', $claves[41]);
        $this->assertSame('G', $claves[48]);
        $this->assertSame('A', $claves[49]);
        $this->assertSame('D', $claves[50]);
        $this->assertSame(
            8,
            $preguntas->pluck('imagen_archivo_id')->unique()->count(),
        );
    }
}
