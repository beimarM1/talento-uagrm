<?php

namespace Database\Seeders;

use App\Models\Archivo;
use App\Models\OpcionPregunta;
use App\Models\Pregunta;
use App\Models\Prueba;
use Database\Seeders\Concerns\UsuarioSemillaSistema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * TEST II — Analogías de herramientas (8 ítems, lámina por pregunta).
 * Fuente: TIPOS-DE-TEST/.../test/9/mejoradas/
 */
class BancoPreguntasAnalogiasHerramientas2Seeder extends Seeder
{
    private const CODIGO_PRUEBA = 'TEST_ANALOGIAS_HERRAMIENTAS_2';

    private const CARPETA_PUBLICA = 'pruebas/analogias-herramientas-2';

    private const INDICACIONES = 'En cada pregunta figura un dibujo numerado seguido por cuatro ilustraciones '
        .'identificadas con las letras A, B, C y D. Observe el dibujo numerado y decida cuál de las cuatro '
        .'ilustraciones con letra se relaciona más estrechamente con la herramienta o pieza numerada.';

    private const TOTAL_ITEMS = 8;

    /** @var list<string> */
    private const LETRAS = ['A', 'B', 'C', 'D'];

    /** @var array<int, string> Clave hoja de respuestas (ítems 1–8; ítem 1: marcan a y b, se usa B por analogía de trowel). */
    private const CLAVES = [
        1 => 'B',
        2 => 'A',
        3 => 'D',
        4 => 'C',
        5 => 'C',
        6 => 'A',
        7 => 'D',
        8 => 'B',
    ];

    public function run(): void
    {
        $prueba = Prueba::query()->where('codigo', self::CODIGO_PRUEBA)->firstOrFail();

        $this->command?->info("Poblando analogías de herramientas II [{$prueba->codigo}] (ID: {$prueba->id})...");

        $this->sincronizarLaminas();
        $archivosPorNumero = $this->registrarArchivos();

        DB::transaction(function () use ($prueba, $archivosPorNumero): void {
            $preguntasIds = Pregunta::query()->where('prueba_id', $prueba->id)->pluck('id');
            if ($preguntasIds->isNotEmpty()) {
                DB::table('talento.respuesta_intento')->whereIn('pregunta_id', $preguntasIds)->delete();
                Pregunta::query()->where('prueba_id', $prueba->id)->delete();
            }

            for ($numero = 1; $numero <= self::TOTAL_ITEMS; $numero++) {
                $pregunta = Pregunta::query()->create([
                    'prueba_id' => $prueba->id,
                    'tipo_prueba' => 'TEST',
                    'orden' => $numero,
                    'enunciado' => $this->enunciado($numero),
                    'imagen_archivo_id' => $archivosPorNumero[$numero] ?? null,
                ]);

                $letraCorrecta = self::CLAVES[$numero];
                $opciones = [];
                foreach (self::LETRAS as $letra) {
                    $opciones[] = [
                        'pregunta_id' => $pregunta->id,
                        'etiqueta' => $letra,
                        'texto' => "Ilustración {$letra}",
                        'puntaje' => $letra === $letraCorrecta ? '1.00' : '0.00',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                OpcionPregunta::query()->insert($opciones);
            }
        });

        $total = Pregunta::query()->where('prueba_id', $prueba->id)->count();
        $this->command?->info("Analogías de herramientas II: {$total} ítems cargados.");
    }

    private function enunciado(int $numero): string
    {
        if ($numero === 1) {
            return self::INDICACIONES."\n\nÍtem {$numero}. "
                .'Seleccione la letra (A, B, C o D) de la ilustración que mejor se relaciona con el dibujo numerado.';
        }

        return "Ítem {$numero}. Seleccione la letra (A, B, C o D) de la ilustración que mejor se relaciona con el dibujo numerado.";
    }

    private function sincronizarLaminas(): void
    {
        $base = dirname(base_path()).DIRECTORY_SEPARATOR.'TIPOS-DE-TEST'.DIRECTORY_SEPARATOR
            .'Habilidades-Aptitudes-específicas'.DIRECTORY_SEPARATOR.'test'.DIRECTORY_SEPARATOR.'9';
        $mejoradas = $base.DIRECTORY_SEPARATOR.'mejoradas';
        $script = $base.DIRECTORY_SEPARATOR.'recortar_laminas.py';

        if (! File::isDirectory($mejoradas)
            || ! File::exists($mejoradas.DIRECTORY_SEPARATOR.'pregunta_01.jpg')) {
            if (File::exists($script)) {
                shell_exec('python '.escapeshellarg($script).' 2>&1');
            }
        }

        $destino = public_path(self::CARPETA_PUBLICA);
        File::ensureDirectoryExists($destino);

        for ($numero = 1; $numero <= self::TOTAL_ITEMS; $numero++) {
            $nombre = sprintf('pregunta_%02d.jpg', $numero);
            $origen = $mejoradas.DIRECTORY_SEPARATOR.$nombre;
            if (! File::exists($origen)) {
                $this->command?->warn("Falta lámina: {$origen}");

                continue;
            }

            File::copy($origen, $destino.DIRECTORY_SEPARATOR.$nombre);
        }
    }

    /**
     * @return array<int, int>
     */
    private function registrarArchivos(): array
    {
        $mapa = [];

        for ($numero = 1; $numero <= self::TOTAL_ITEMS; $numero++) {
            $nombre = sprintf('pregunta_%02d.jpg', $numero);
            $clave = self::CARPETA_PUBLICA.'/'.$nombre;
            $ruta = public_path($clave);

            if (! File::exists($ruta)) {
                continue;
            }

            $archivo = Archivo::query()->updateOrCreate(
                ['clave_almacenamiento' => $clave],
                [
                    'nombre_original' => $nombre,
                    'mime_type' => 'image/jpeg',
                    'tamano_bytes' => File::size($ruta),
                    'hash_sha256' => hash_file('sha256', $ruta),
                    'subido_por' => UsuarioSemillaSistema::id(),
                ],
            );

            $mapa[$numero] = (int) $archivo->id;
        }

        return $mapa;
    }
}
