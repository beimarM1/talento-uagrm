<?php

namespace Database\Seeders;

use App\Models\Pregunta;
use App\Models\Prueba;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Banco de codificación (test I herramientas en BancoPreguntasReconocimientoHerramientasSeeder).
 */
class BancoPreguntasEspecificasSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::libros() as $codigo => $items) {
            $prueba = Prueba::query()->where('codigo', $codigo)->first();
            if ($prueba === null) {
                continue;
            }

            DB::transaction(function () use ($prueba, $items): void {
                $ids = Pregunta::query()->where('prueba_id', $prueba->id)->pluck('id');
                if ($ids->isNotEmpty()) {
                    DB::table('talento.respuesta_intento')->whereIn('pregunta_id', $ids)->delete();
                    Pregunta::query()->where('prueba_id', $prueba->id)->delete();
                }

                foreach ($items as $orden => $item) {
                    $pregunta = Pregunta::query()->create([
                        'prueba_id' => $prueba->id,
                        'tipo_prueba' => 'TEST',
                        'orden' => $orden + 1,
                        'enunciado' => $item['enunciado'],
                    ]);

                    foreach ($item['opciones'] as $opcion) {
                        $pregunta->opciones()->create([
                            'etiqueta' => $opcion['etiqueta'],
                            'texto' => $opcion['texto'],
                            'puntaje' => $opcion['puntaje'],
                        ]);
                    }
                }
            });

            $this->command?->info("{$codigo}: ".count($items).' preguntas.');
        }
    }

    /**
     * @return array<string, list<array{enunciado: string, opciones: list<array{etiqueta: string, texto: string, puntaje: int}>}>>
     */
    private static function libros(): array
    {
        return [];
    }

    /**
     * @param  list<array{0: string, 1: int}>  $opciones
     * @return array{enunciado: string, opciones: list<array{etiqueta: string, texto: string, puntaje: int}>}
     */
    private static function item(string $enunciado, array $opciones): array
    {
        $letras = ['A', 'B', 'C', 'D'];
        $armadas = [];
        foreach ($opciones as $indice => [$texto, $puntaje]) {
            $armadas[] = ['etiqueta' => $letras[$indice], 'texto' => $texto, 'puntaje' => $puntaje];
        }

        return ['enunciado' => $enunciado, 'opciones' => $armadas];
    }
}
