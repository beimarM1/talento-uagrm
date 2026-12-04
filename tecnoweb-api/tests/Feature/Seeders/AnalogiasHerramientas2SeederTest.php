<?php

namespace Tests\Feature\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasAnalogiasHerramientas2Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AnalogiasHerramientas2SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_ocho_items_con_indicaciones_y_lamina_por_pregunta(): void
    {
        $this->seed(BancoPreguntasAnalogiasHerramientas2Seeder::class);

        $prueba = Prueba::query()->where('codigo', 'TEST_ANALOGIAS_HERRAMIENTAS_2')->firstOrFail();
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(8, $preguntas);
        $this->assertSame('Analogías de herramientas II', $prueba->nombre);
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
        $this->assertSame('B', $clavePrimera);
        $this->assertSame('B', $claveOctava);

        $this->assertTrue(File::exists(public_path('pruebas/analogias-herramientas-2/pregunta_01.jpg')));
    }
}
