<?php

namespace Database\Seeders;

use App\Enums\DepartamentoCi;
use App\Enums\EstadoEtapa;
use App\Enums\EstadoPostulacion;
use App\Models\IntentoPrueba;
use App\Models\Postulacion;
use App\Models\RespuestaIntento;
use App\Models\ResultadoPrueba;
use Database\Seeders\Concerns\SiembraPostulacionEgresado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use RuntimeException;

/**
 * Egresado de Ingeniería de Sistemas con la batería psicológica respondida al 100 %
 * (todas las preguntas de cada test asignado), sin buscar buen puntaje.
 *
 * Requiere: catálogo, bancos de preguntas y DemoSeeder (convocatoria Ingeniería de Sistemas).
 * La etapa psicológica suele tener 4 tests (personalidad, inteligencia, habilidades blandas, aptitud específica).
 *
 * php artisan db:seed --class=Database\\Seeders\\EgresadoSistemasBateriaCompletaSeeder --force
 *
 * Acceso: sistemas.bateria.completa@talento.test / password123
 */
class EgresadoSistemasBateriaCompletaSeeder extends Seeder
{
    use SiembraPostulacionEgresado;

    public function run(): void
    {
        if (App::isProduction()) {
            throw new RuntimeException('EgresadoSistemasBateriaCompletaSeeder no se ejecuta en producción.');
        }

        $this->command?->info('Generando egresado (Sistemas) con batería psicológica completa y respuestas de puntaje bajo…');

        $this->call(AlinearBancoEvaluacionSeeder::class);

        $this->seedCandidatosEgresados([self::candidato()]);

        $postulacion = Postulacion::query()
            ->whereHas('persona.usuario', fn ($q) => $q->where('correo', self::candidato()['correo']))
            ->latest('id')
            ->first();

        if ($postulacion === null) {
            $this->command?->warn('No se creó la postulación; revisa carrera/convocatoria.');

            return;
        }

        $this->habilitarConsultaResultados($postulacion);

        $this->command?->info("Postulación #{$postulacion->id} ({$postulacion->codigo})");
        $this->resumirIntentos($postulacion->id);
    }

    /** Deja la postulación activa aunque los umbrales hayan reprobado por puntaje bajo. */
    private function habilitarConsultaResultados(Postulacion $postulacion): void
    {
        $postulacion->update(['estado' => EstadoPostulacion::EnProceso]);

        $postulacion->etapas()
            ->whereHas('procesoEtapa.etapa', fn ($q) => $q->where('codigo', 'EVALUACION_PSICOLOGICA'))
            ->update([
                'estado' => EstadoEtapa::Aprobada,
                'finalizada_en' => now(),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function candidato(): array
    {
        return [
            'meta_fase' => 5,
            'correo' => 'sistemas.bateria.completa@talento.test',
            'password' => 'password123',
            'nombres' => 'Marco',
            'apellido_paterno' => 'Villca',
            'apellido_materno' => 'Rojas',
            'ci_numero' => '9456123',
            'ci_complemento' => '',
            'ci_expedido' => DepartamentoCi::SantaCruz,
            'fecha_nacimiento' => '2001-10-08',
            'telefono' => '755123456',
            'registro_universitario' => '219145612',
            'anio_egreso' => 2025,
            'ppa' => '72.00',
            'carrera_like' => '%Ingeniería de Sistemas%',
            /** La batería cognitiva se completa con la opción de menor puntaje. */
            'calidad_psico' => 0.0,
            'likert_patron' => [3, 4, 2, 5, 4, 3, 5, 2],
        ];
    }

    private function resumirIntentos(int $postulacionId): void
    {
        $intentos = IntentoPrueba::query()
            ->with(['procesoPrueba.prueba'])
            ->withCount('respuestas')
            ->where('postulacion_id', $postulacionId)
            ->orderBy('id')
            ->get();

        if ($intentos->isEmpty()) {
            $this->command?->warn('No hay intentos de prueba registrados.');

            return;
        }

        $this->command?->info('Tests rendidos en evaluación psicológica: '.$intentos->count());
        foreach ($intentos as $intento) {
            $codigo = $intento->procesoPrueba?->prueba?->codigo ?? '?';
            $nombre = $intento->procesoPrueba?->prueba?->nombre ?? '';
            $limite = (int) ($intento->procesoPrueba?->prueba?->limite_preguntas ?? $intento->respuestas_count);
            $respondidas = (int) RespuestaIntento::query()
                ->where('intento_id', $intento->id)
                ->whereNotNull('opcion_id')
                ->count();
            $resultado = ResultadoPrueba::query()->where('intento_id', $intento->id)->first();
            $pct = $resultado?->puntaje_normalizado;
            $aprobada = $resultado?->aprobada;

            $this->command?->line(sprintf(
                '  • %s (%s): %d/%d ítems respondidos | resultado %s%% | aprobada=%s',
                $codigo,
                $nombre,
                $respondidas,
                max($limite, $intento->respuestas_count),
                $pct !== null ? number_format((float) $pct, 1) : '—',
                $aprobada === null ? '—' : ($aprobada ? 'sí' : 'no'),
            ));
        }

        $this->command?->info("\nInicia sesión como sistemas.bateria.completa@talento.test / password123 y abre la postulación para ver resultados e informe.");
    }
}