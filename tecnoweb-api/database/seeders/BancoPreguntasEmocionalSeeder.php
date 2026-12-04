<?php

namespace Database\Seeders;

use App\Models\Prueba;
use Illuminate\Database\Seeder;

/**
 * Deja inactivo el código legacy TEST_INTELIGENCIA_EMOCIONAL (alias histórico de TMMS).
 * Los dos libros visibles son TMMS_24 y TEST_HABILIDADES_BLANDAS.
 */
class BancoPreguntasEmocionalSeeder extends Seeder
{
    public function run(): void
    {
        $legacy = Prueba::query()->where('codigo', 'TEST_INTELIGENCIA_EMOCIONAL')->first();

        if ($legacy === null) {
            $this->command?->info('No hay TEST_INTELIGENCIA_EMOCIONAL en catálogo (ok).');

            return;
        }

        $legacy->update([
            'activa' => false,
            'es_plantilla' => false,
            'nombre' => 'Inteligencia emocional (código antiguo)',
            'descripcion' => 'Retirado: usar TMMS_24 o TEST_HABILIDADES_BLANDAS.',
            'limite_preguntas' => 0,
        ]);

        $this->command?->info('✓ TEST_INTELIGENCIA_EMOCIONAL quedó fuera del banco visible.');
    }
}