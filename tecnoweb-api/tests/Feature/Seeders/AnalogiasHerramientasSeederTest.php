<?php

namespace Tests\Feature\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasAnalogiasHerramientasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AnalogiasHerramientasSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_ocho_items_con_indicaciones_y_lamina_por_pregunta(): void
    {
        $this->seed(BancoPreguntasAnalogiasHerramientasSeeder::class);

        $prueba = Prueba::query()->where('codigo', 'TEST_ANALOGIAS_HERRAMIENTAS')->firstOrFail();
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(8, $preguntas);
        $this->assertSame('Analogías de herramientas I', $prueba->nombre);
        $this->assertStringContainsString('En cada pregunta figura un dibujo numerado', $preguntas->first()->enunciado);

        $this->assertSame(
            8,
            $preguntas->pluck('imagen_archivo_id')->filter()->unique()->count(),
        );

        foreach ($preguntas as $pregunta) {
            $this->assertCount(4, $pregunta->opciones);
            $this->assertCount(1, $pregunta->opciones->filter(fn ($o): bool => (float) $o->puntaje === 1.0));
        }

        $clavePrimera = $preguntas[0]->opciones->first(fn ($o) => (float) $o->puntaje === 1.0)?->etiqueta;
        $claveOctava = $preguntas[7]->opciones->first(fn ($o) => (float) $o->puntaje === 1.0)?->etiqueta;
        $this->assertSame('A', $clavePrimera);
        $this->assertSame('D', $claveOctava);

        $this->assertTrue(File::exists(public_path('pruebas/analogias-herramientas/pregunta_01.jpg')));
    }
}
