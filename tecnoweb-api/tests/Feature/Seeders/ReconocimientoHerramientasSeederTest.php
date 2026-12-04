<?php

namespace Tests\Feature\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasReconocimientoHerramientasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReconocimientoHerramientasSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_once_tareas_con_indicaciones_lamina_y_opciones_a_i(): void
    {
        $this->seed(BancoPreguntasReconocimientoHerramientasSeeder::class);

        $prueba = Prueba::query()->where('codigo', 'TEST_APTITUD_MECANICA')->firstOrFail();
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(11, $preguntas);
        $this->assertSame('Reconocimiento de herramientas I', $prueba->nombre);
        $this->assertStringContainsString('Los elementos de la lista son tareas', $preguntas->first()->enunciado);
        $this->assertStringContainsString('ladrillo', $preguntas->first()->enunciado);

        foreach ($preguntas as $pregunta) {
            $this->assertNotNull($pregunta->imagen_archivo_id);
            $this->assertCount(9, $pregunta->opciones);
            $this->assertCount(1, $pregunta->opciones->filter(fn ($o): bool => (float) $o->puntaje === 1.0));
        }

        $correcta = $preguntas->first()->opciones->first(fn ($o) => (float) $o->puntaje === 1.0)?->etiqueta;
        $this->assertSame('A', $correcta);
        $ultima = $preguntas->last()->opciones->first(fn ($o) => (float) $o->puntaje === 1.0)?->etiqueta;
        $this->assertSame('I', $ultima);

        $this->assertTrue(
            File::exists(public_path('pruebas/reconocimiento-herramientas/lamina_herramientas.jpg')),
        );
    }
}
