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
 * TEST III — Seguimientos y laberintos (50 ítems: seguimientos 1–48 y laberintos 49–50).
 * Láminas: TIPOS-DE-TEST/.../test/3/mejoradas/
 */
class BancoPreguntasSeguimientosLaberintosSeeder extends Seeder
{
    private const TOTAL_ITEMS = 50;

    /** Letra correcta por ítem de seguimiento (1–48). */
    private const CLAVES_SEGUIMIENTO = [
        1 => 'D', 2 => 'A', 3 => 'B', 4 => 'F', 5 => 'H', 6 => 'G', 7 => 'C', 8 => 'E',
        9 => 'A', 10 => 'C', 11 => 'E', 12 => 'F', 13 => 'G', 14 => 'H', 15 => 'B', 16 => 'D',
        17 => 'E', 18 => 'C', 19 => 'A', 20 => 'H', 21 => 'G', 22 => 'D', 23 => 'F', 24 => 'B',
        25 => 'B', 26 => 'A', 27 => 'D', 28 => 'C', 29 => 'F', 30 => 'H', 31 => 'G', 32 => 'E',
        33 => 'B', 34 => 'C', 35 => 'D', 36 => 'A', 37 => 'H', 38 => 'E', 39 => 'F', 40 => 'G',
        41 => 'E', 42 => 'A', 43 => 'D', 44 => 'H', 45 => 'F', 46 => 'B', 47 => 'C', 48 => 'G',
    ];

    /** @var array<int, array{correcta: string, opciones: list<string>, enunciado: string, lamina: string}> */
    private const LABERINTOS = [
        49 => [
            'correcta' => 'A',
            'opciones' => ['A', 'B', 'C', 'D', 'E'],
            'enunciado' => 'Ítem 49. En el laberinto de la lámina, partiendo de la entrada I, '
                .'indique la salida (A–E) por la que llega al fondo sin atravesar una línea continua.',
            'lamina' => 'lamina_laberinto_49.png',
        ],
        50 => [
            'correcta' => 'D',
            'opciones' => ['A', 'B', 'C', 'D'],
            'enunciado' => 'Ítem 50. En el laberinto de la lámina, ¿por cuál de las entradas '
                .'A, B, C o D (lado izquierdo) se puede llegar a la salida E sin atravesar paredes?',
            'lamina' => 'lamina_laberinto_50.png',
        ],
    ];

    /** @var list<string> */
    private const LETRAS_A_H = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    /**
     * @return list<array{min: int, max: int, archivo: string, origen: string}>
     */
    private static function laminas(): array
    {
        return [
            [
                'min' => 1,
                'max' => 8,
                'archivo' => 'lamina_01_08.png',
                'origen' => 'Escáner_20261105 (9).png',
            ],
            [
                'min' => 9,
                'max' => 16,
                'archivo' => 'lamina_09_16.png',
                'origen' => 'Escáner_20261105 (9)546.png',
            ],
            [
                'min' => 17,
                'max' => 24,
                'archivo' => 'lamina_17_24.png',
                'origen' => 'Escáner_20261105 (9)1.png',
            ],
            [
                'min' => 25,
                'max' => 32,
                'archivo' => 'lamina_25_32.png',
                'origen' => 'Escáner_20261105 (9)555.png',
            ],
            [
                'min' => 33,
                'max' => 40,
                'archivo' => 'lamina_33_40.png',
                'origen' => 'Escáner_20261105 (10)111.png',
            ],
            [
                'min' => 41,
                'max' => 48,
                'archivo' => 'lamina_41_48.png',
                'origen' => '34354.png',
            ],
            [
                'min' => 49,
                'max' => 49,
                'archivo' => 'lamina_laberinto_49.png',
                'origen' => 'Escáner_20261105 (10).png',
            ],
            [
                'min' => 50,
                'max' => 50,
                'archivo' => 'lamina_laberinto_50.png',
                'origen' => 'Escáner_20261105 (10)6565.png',
            ],
        ];
    }

    public function run(): void
    {
        $prueba = Prueba::query()->where('codigo', 'TEST_LABERINTOS_VISOESPACIAL')->firstOrFail();

        $this->command?->info("Poblando seguimientos y laberintos [{$prueba->codigo}] (ID: {$prueba->id})...");

        $this->sincronizarLaminas();
        $archivosPorLamina = $this->registrarArchivos();

        DB::transaction(function () use ($prueba, $archivosPorLamina): void {
            $preguntasIds = Pregunta::query()->where('prueba_id', $prueba->id)->pluck('id');
            if ($preguntasIds->isNotEmpty()) {
                DB::table('talento.respuesta_intento')->whereIn('pregunta_id', $preguntasIds)->delete();
                Pregunta::query()->where('prueba_id', $prueba->id)->delete();
            }

            for ($n = 1; $n <= self::TOTAL_ITEMS; $n++) {
                $archivoId = $this->archivoIdParaItem($n, $archivosPorLamina);

                if (isset(self::LABERINTOS[$n])) {
                    $this->crearLaberinto($prueba->id, $n, $archivoId, self::LABERINTOS[$n]);

                    continue;
                }

                $letraCorrecta = self::CLAVES_SEGUIMIENTO[$n];
                $pregunta = Pregunta::query()->create([
                    'prueba_id' => $prueba->id,
                    'tipo_prueba' => 'TEST',
                    'orden' => $n,
                    'enunciado' => "Ítem {$n}. En la lámina de seguimientos, siga el camino que parte del número {$n} "
                        .'y seleccione la letra (A–H) en la que termina.',
                    'imagen_archivo_id' => $archivoId,
                ]);

                $this->insertarOpcionesLetras($pregunta->id, self::LETRAS_A_H, $letraCorrecta);
            }
        });

        $total = Pregunta::query()->where('prueba_id', $prueba->id)->count();
        $this->command?->info("Seguimientos y laberintos: {$total} ítems cargados.");
    }

    /**
     * @param  array{correcta: string, opciones: list<string>, enunciado: string, lamina: string}  $datos
     */
    private function crearLaberinto(int $pruebaId, int $orden, ?int $archivoId, array $datos): void
    {
        $pregunta = Pregunta::query()->create([
            'prueba_id' => $pruebaId,
            'tipo_prueba' => 'TEST',
            'orden' => $orden,
            'enunciado' => $datos['enunciado'],
            'imagen_archivo_id' => $archivoId,
        ]);

        $this->insertarOpcionesLetras($pregunta->id, $datos['opciones'], $datos['correcta']);
    }

    /**
     * @param  list<string>  $letras
     */
    private function insertarOpcionesLetras(int $preguntaId, array $letras, string $correcta): void
    {
        $opciones = [];
        foreach ($letras as $letra) {
            $opciones[] = [
                'pregunta_id' => $preguntaId,
                'etiqueta' => $letra,
                'texto' => "Letra {$letra}",
                'puntaje' => $letra === $correcta ? '1.00' : '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        OpcionPregunta::query()->insert($opciones);
    }

    private function sincronizarLaminas(): void
    {
        $baseOrigen = dirname(base_path()).DIRECTORY_SEPARATOR.'TIPOS-DE-TEST'.DIRECTORY_SEPARATOR
            .'Habilidades-Aptitudes-específicas'.DIRECTORY_SEPARATOR.'test'.DIRECTORY_SEPARATOR.'3'
            .DIRECTORY_SEPARATOR.'mejoradas';
        $destino = public_path('pruebas/seguimientos-laberintos');
        File::ensureDirectoryExists($destino);

        foreach (self::laminas() as $lamina) {
            $origen = $baseOrigen.DIRECTORY_SEPARATOR.$lamina['origen'];
            $rutaDestino = $destino.DIRECTORY_SEPARATOR.$lamina['archivo'];
            if (! File::exists($origen)) {
                $this->command?->warn("Falta lámina: {$origen}");

                continue;
            }

            File::copy($origen, $rutaDestino);
        }
    }

    /**
     * @return array<string, int>
     */
    private function registrarArchivos(): array
    {
        $mapa = [];
        $basePublic = public_path('pruebas/seguimientos-laberintos');

        foreach (self::laminas() as $lamina) {
            $ruta = $basePublic.DIRECTORY_SEPARATOR.$lamina['archivo'];
            if (! File::exists($ruta)) {
                continue;
            }

            $clave = "pruebas/seguimientos-laberintos/{$lamina['archivo']}";
            $archivo = Archivo::query()->updateOrCreate(
                ['clave_almacenamiento' => $clave],
                [
                    'nombre_original' => $lamina['archivo'],
                    'mime_type' => 'image/png',
                    'tamano_bytes' => File::size($ruta),
                    'hash_sha256' => hash_file('sha256', $ruta),
                    'subido_por' => UsuarioSemillaSistema::id(),
                ],
            );

            $mapa[$lamina['archivo']] = (int) $archivo->id;
        }

        return $mapa;
    }

    /**
     * @param  array<string, int>  $archivosPorLamina
     */
    private function archivoIdParaItem(int $numero, array $archivosPorLamina): ?int
    {
        foreach (self::laminas() as $lamina) {
            if ($numero >= $lamina['min'] && $numero <= $lamina['max']) {
                return $archivosPorLamina[$lamina['archivo']] ?? null;
            }
        }

        return null;
    }
}
