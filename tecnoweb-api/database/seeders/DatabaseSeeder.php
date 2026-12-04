<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed del catálogo y bancos. Idempotente: re-ejecutable en servidor (--force).
     *
     * Producción: php artisan migrate --force && php artisan db:seed --force
     * (DemoSeeder no corre en producción.)
     */
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);
        $this->call(PermisoSeeder::class);
        $this->call(BancoPreguntasSeeder::class);
        $this->call(BancoPreguntasInteligenciaSeeder::class);
        $this->call(BancoPreguntasLecturaSeeder::class);
        $this->call(BancoPreguntasLecturaTest1Seeder::class);
        $this->call(BancoPreguntasPurdueSeeder::class);
        $this->call(BancoPreguntasPurdueFormaBSeeder::class);
        $this->call(BancoPreguntasTmms24OficialSeeder::class);
        $this->call(BancoPreguntasHabilidadesBlandasSeeder::class);
        $this->call(BancoPreguntasEmocionalSeeder::class);
        $this->call(BancoPreguntas16PfFormaBSeeder::class);
        $this->call(BancoPreguntasDominosSeeder::class);
        $this->call(BancoPreguntasRavenSeeder::class);
        $this->call(BancoPreguntasCodificacionLetrasSimbolosSeeder::class);
        $this->call(BancoPreguntasContarCrucesCerosSeeder::class);
        $this->call(BancoPreguntasSeguimientosLaberintosSeeder::class);
        $this->call(BancoPreguntasReconocimientoHerramientasSeeder::class);
        $this->call(BancoPreguntasReconocimientoHerramientas2Seeder::class);
        $this->call(BancoPreguntasAnalogiasHerramientasSeeder::class);
        $this->call(BancoPreguntasAnalogiasHerramientas2Seeder::class);
        $this->call(BancoPreguntasEspecificasSeeder::class);
        $this->call(AlinearBancoEvaluacionSeeder::class);

        if (! App::isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
