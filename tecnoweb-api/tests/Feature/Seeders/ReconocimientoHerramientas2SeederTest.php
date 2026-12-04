<?php

namespace Tests\Feature\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasReconocimientoHerramientas2Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReconocimientoHerramientas2SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_treinta_y_un_items_con_una_sola_lamina(): void
    {
        $this->seed(BancoPreguntasReconocimientoHerramientas2Seeder::class);

        $prueba = Prueba::query()->where('codigo', 'TEST_RECONOCIMIENTO_HERRAMIENTAS_2')->firstOrFail();
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(31, $preguntas);
        $this->assertStringContainsString('Los elementos de la lista son tareas', $preguntas->first()->enunciado);
        $this->assertSame(
            1,
            $preguntas->pluck('imagen_archivo_id')->filter()->unique()->count(),
        );

        foreach ($preguntas as $pregunta) {
            $this->assertCount(25, $pregunta->opciones);
            $this->assertCount(1, $pregunta->opciones->filter(fn ($o): bool => (float) $o->puntaje === 1.0));
        }

        $primera = $preguntas->first()->opciones->first(fn ($o) => (float) $o->puntaje === 1.0)?->etiqueta;
        $ultima = $preguntas->last()->opciones->first(fn ($o) => (float) $o->puntaje === 1.0)?->etiqueta;
        $this->assertSame('A', $primera);
        $this->assertSame('U', $ultima);

        $this->assertTrue(
            File::exists(public_path('pruebas/reconocimiento-herramientas-2/lamina_herramientas_a_z.jpg')),
        );
    }
}
