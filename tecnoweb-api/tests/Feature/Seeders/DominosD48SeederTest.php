<?php

namespace Tests\Feature\Seeders;

use App\Enums\FamiliaPrueba;
use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\BancoPreguntasDominosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DominosD48SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_item_tiene_49_fichas_y_una_sola_correcta(): void
    {
        $this->seed(BancoPreguntasDominosSeeder::class);

        $prueba = Prueba::query()->where('codigo', 'DOMINOS_D48')->firstOrFail();
        $this->assertSame(FamiliaPrueba::Inteligencia, $prueba->familia);
        $preguntas = Pregunta::query()->where('prueba_id', $prueba->id)->orderBy('orden')->get();

        $this->assertCount(48, $preguntas);

        foreach ($preguntas as $pregunta) {
            $this->assertCount(49, $pregunta->opciones);
            $this->assertCount(
                1,
                $pregunta->opciones->filter(fn ($o): bool => (float) $o->puntaje === 1.0),
            );
            $correcta = $pregunta->opciones->first(fn ($o) => (float) $o->puntaje === 1.0);
            $this->assertMatchesRegularExpression('/^\[[0-6]\|[0-6]\]$/', $correcta?->texto ?? '');
        }

        $primera = $preguntas->first()->opciones->first(fn ($o) => (float) $o->puntaje === 1.0);
        $this->assertSame('[2|4]', $primera?->texto);
    }
}
