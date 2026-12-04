<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SiembraBancoTmms24;
use Illuminate\Database\Seeder;

/**
 * Segundo libro de habilidades blandas (forma B, código TEST_HABILIDADES_BLANDAS).
 *
 * php artisan db:seed --class=Database\\Seeders\\BancoPreguntasHabilidadesBlandasSeeder --force
 */
class BancoPreguntasHabilidadesBlandasSeeder extends Seeder
{
    public function run(): void
    {
        SiembraBancoTmms24::ejecutar(SiembraBancoTmms24::CODIGO_FORMA_B, $this->command, forzarReemplazo: false);
    }
}