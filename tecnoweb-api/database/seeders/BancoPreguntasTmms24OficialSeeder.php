<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SiembraBancoTmms24;
use Illuminate\Database\Seeder;

/**
 * Libro oficial del PDF (código TMMS_24). Idempotente: no pisa si hay intentos.
 *
 * php artisan db:seed --class=Database\\Seeders\\BancoPreguntasTmms24OficialSeeder --force
 */
class BancoPreguntasTmms24OficialSeeder extends Seeder
{
    public function run(): void
    {
        SiembraBancoTmms24::ejecutar(SiembraBancoTmms24::CODIGO_OFICIAL, $this->command, forzarReemplazo: false);
    }
}