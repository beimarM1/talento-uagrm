<?php

namespace Tests\Feature\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasContarCrucesCerosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContarCrucesCerosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_las_24_preguntas_con_la_grilla_y_una_sola_respuesta_correcta(): void
    {
        $this->seed(BancoPreguntasContarCrucesCerosSeeder::class);

        $prueba = Prueba::query()->where('codigo', 'TEST_CONTAR_CRUCES_CEROS')->firstOrFail();
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(24, $preguntas);
        $this->assertSame(600, $prueba->tiempo_limite_seg);
        $this->assertNotNull($preguntas->first()->imagen_archivo_id);
        $this->assertSame(
            1,
            $preguntas->pluck('imagen_archivo_id')->unique()->count(),
        );

        $claves = [];
        foreach ($preguntas as $pregunta) {
            $this->assertCount(5, $pregunta->opciones);
            $correctas = $pregunta->opciones->filter(fn ($opcion): bool => (float) $opcion->puntaje === 1.0);
            $this->assertCount(1, $correctas);
            $claves[$pregunta->orden] = $correctas->first()->etiqueta;
        }

        $this->assertSame([
            1 => 'B', 2 => 'A', 3 => 'E', 4 => 'E', 5 => 'B', 6 => 'E',
            7 => 'E', 8 => 'C', 9 => 'C', 10 => 'E', 11 => 'B', 12 => 'E',
            13 => 'B', 14 => 'D', 15 => 'A', 16 => 'B', 17 => 'A', 18 => 'E',
            19 => 'D', 20 => 'C', 21 => 'E', 22 => 'A', 23 => 'D', 24 => 'C',
        ], $claves);
    }
}
