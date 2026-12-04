<?php

namespace Tests\Feature\Seeders;

use App\Catalogos\DimensionesInteligenciaEmocional;
use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasHabilidadesBlandasSeeder;
use Database\Seeders\BancoPreguntasTmms24OficialSeeder;
use Database\Seeders\BancoPreguntasTmms24Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tmms24SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_dos_libros_con_24_items_cada_uno(): void
    {
        $this->seed(BancoPreguntasTmms24OficialSeeder::class);
        $this->seed(BancoPreguntasHabilidadesBlandasSeeder::class);

        foreach (['TMMS_24', 'TEST_HABILIDADES_BLANDAS'] as $codigo) {
            $prueba = Prueba::query()->where('codigo', $codigo)->firstOrFail();
            $preguntas = Pregunta::query()
                ->where('prueba_id', $prueba->id)
                ->with('dimension:id,codigo')
                ->orderBy('orden')
                ->get();

            $this->assertCount(DimensionesInteligenciaEmocional::TOTAL_ITEMS, $preguntas);
            $this->assertSame(24, $prueba->fresh()->limite_preguntas);
            $this->assertTrue($prueba->activa);

            foreach ($preguntas as $pregunta) {
                $this->assertCount(5, $pregunta->opciones);
            }
        }

        $oficial = Pregunta::query()
            ->whereHas('prueba', fn ($q) => $q->where('codigo', 'TMMS_24'))
            ->orderBy('orden')
            ->value('enunciado');
        $formaB = Pregunta::query()
            ->whereHas('prueba', fn ($q) => $q->where('codigo', 'TEST_HABILIDADES_BLANDAS'))
            ->orderBy('orden')
            ->value('enunciado');

        $this->assertSame('Presto mucha atención a los sentimientos.', $oficial);
        $this->assertSame('Presto mucha atención a los sentimientos.', $formaB);
        $this->assertNotSame(
            Pregunta::query()->whereHas('prueba', fn ($q) => $q->where('codigo', 'TMMS_24'))->orderBy('orden')->pluck('id')->all(),
            Pregunta::query()->whereHas('prueba', fn ($q) => $q->where('codigo', 'TEST_HABILIDADES_BLANDAS'))->orderBy('orden')->pluck('id')->all(),
        );
    }

    public function test_seeder_forzado_repone_el_libro_oficial(): void
    {
        $this->seed(BancoPreguntasTmms24OficialSeeder::class);
        $prueba = Prueba::query()->where('codigo', 'TMMS_24')->firstOrFail();

        Pregunta::query()->where('prueba_id', $prueba->id)->where('orden', 1)->update([
            'enunciado' => 'Texto alterado para prueba.',
        ]);

        $this->seed(BancoPreguntasTmms24Seeder::class);

        $primera = Pregunta::query()->where('prueba_id', $prueba->id)->where('orden', 1)->firstOrFail();
        $this->assertSame('Presto mucha atención a los sentimientos.', $primera->enunciado);
    }
}