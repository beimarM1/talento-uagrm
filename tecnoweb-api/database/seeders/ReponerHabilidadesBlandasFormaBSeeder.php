<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SiembraBancoTmms24;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

/**
 * Repone TEST_HABILIDADES_BLANDAS (forma B) en desarrollo.
 */
class ReponerHabilidadesBlandasFormaBSeeder extends Seeder
{
    public function run(): void
    {
        if (App::isProduction()) {
            $this->command?->error('No se ejecuta en producción.');

            return;
        }

        SiembraBancoTmms24::ejecutar(SiembraBancoTmms24::CODIGO_FORMA_B, $this->command, forzarReemplazo: true);
    }
}