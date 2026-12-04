<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SiembraBancoTmms24;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

/**
 * Repone por completo el libro oficial TMMS_24 (desarrollo).
 *
 * php artisan db:seed --class=Database\\Seeders\\BancoPreguntasTmms24Seeder --force
 */
class BancoPreguntasTmms24Seeder extends Seeder
{
    public function run(): void
    {
        if (App::isProduction()) {
            $this->command?->error('BancoPreguntasTmms24Seeder no se ejecuta en producción (reemplazo destructivo).');

            return;
        }

        SiembraBancoTmms24::ejecutar(SiembraBancoTmms24::CODIGO_OFICIAL, $this->command, forzarReemplazo: true);
    }
}