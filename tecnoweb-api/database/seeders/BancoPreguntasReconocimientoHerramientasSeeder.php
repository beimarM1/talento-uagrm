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
 * TEST I — Reconocimiento de herramientas (11 ítems, lámina A–I).
 * Fuente: TIPOS-DE-TEST/.../test/6 (p. 193 del libro + hoja de respuestas).
 */
class BancoPreguntasReconocimientoHerramientasSeeder extends Seeder
{
    private const CODIGO_PRUEBA = 'TEST_APTITUD_MECANICA';

    private const CARPETA_PUBLICA = 'pruebas/reconocimiento-herramientas';

    private const ORIGEN_LAMINA_GEMINI = 'Gemini_Generated_Image_p68kcfp68kcfp68k.jpg';

    private ?string $claveLaminaPublica = null;

    private const INDICACIONES = 'Los elementos de la lista son tareas, cada una de las cuales requiere normalmente '
        .'la utilización de una de las herramientas o piezas de las ilustraciones (letras A–I). '
        .'Lea cada elemento y, para ese trabajo, seleccione la herramienta o pieza necesaria.';

    /** @var list<string> */
    private const LETRAS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];

    /** @var array<int, string> */
    private const CLAVES = [
        1 => 'A',
        2 => 'F',
        3 => 'E',
        4 => 'D',
        5 => 'H',
        6 => 'G',
        7 => 'B',
        8 => 'B',
        9 => 'A',
        10 => 'E',
        11 => 'I',
    ];

    /**
     * @return list<string>
     */
    private static function tareas(): array
    {
        return [
            'Taladrar un agujero de 2,17 cm. en una pared de ladrillo.',
            'Apretar un acoplamiento de un tubo de conducción de agua.',
            'Cortar un cable de acero en torón de 1,27 cm.',
            'Apretar una tuerca de fijación de una caja de descarga montada en superficie.',
            'Hacer volutas en madera.',
            'Redondear un agujero de una chapa metálica.',
            'Desconchar la esquina de un ladrillo.',
            'Eliminar un borde de 0,63 cm. de una chapa metálica.',
            'Hacer un agujero para introducir una rosca en un bloque de acero.',
            'Convertir una varilla de latón de cuatro pies en piezas de un pie.',
            'Hacer un agujero en una puerta para una cerradura cilíndrica.',
        ];
    }

    public function run(): void
    {
        $prueba = Prueba::query()->where('codigo', self::CODIGO_PRUEBA)->firstOrFail();

        $this->command?->info("Poblando reconocimiento de herramientas [{$prueba->codigo}] (ID: {$prueba->id})...");

        $this->sincronizarLamina();
        $archivoId = $this->registrarArchivo();

        DB::transaction(function () use ($prueba, $archivoId): void {
            $preguntasIds = Pregunta::query()->where('prueba_id', $prueba->id)->pluck('id');
            if ($preguntasIds->isNotEmpty()) {
                DB::table('talento.respuesta_intento')->whereIn('pregunta_id', $preguntasIds)->delete();
                Pregunta::query()->where('prueba_id', $prueba->id)->delete();
            }

            foreach (self::tareas() as $indice => $tarea) {
                $numero = $indice + 1;
                $enunciado = $this->enunciado($numero, $tarea);

                $pregunta = Pregunta::query()->create([
                    'prueba_id' => $prueba->id,
                    'tipo_prueba' => 'TEST',
                    'orden' => $numero,
                    'enunciado' => $enunciado,
                    'imagen_archivo_id' => $archivoId,
                ]);

                $letraCorrecta = self::CLAVES[$numero];
                $opciones = [];
                foreach (self::LETRAS as $letra) {
                    $opciones[] = [
                        'pregunta_id' => $pregunta->id,
                        'etiqueta' => $letra,
                        'texto' => "Herramienta {$letra}",
                        'puntaje' => $letra === $letraCorrecta ? '1.00' : '0.00',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                OpcionPregunta::query()->insert($opciones);
            }
        });

        $total = Pregunta::query()->where('prueba_id', $prueba->id)->count();
        $this->command?->info("Reconocimiento de herramientas: {$total} ítems cargados.");
    }

    private function enunciado(int $numero, string $tarea): string
    {
        if ($numero === 1) {
            return self::INDICACIONES."\n\nÍtem {$numero}. {$tarea} "
                .'Seleccione la letra de la herramienta en la lámina.';
        }

        return "Ítem {$numero}. {$tarea} Seleccione la letra de la herramienta en la lámina (A–I).";
    }

    private function sincronizarLamina(): void
    {
        $base = dirname(base_path()).DIRECTORY_SEPARATOR.'TIPOS-DE-TEST'.DIRECTORY_SEPARATOR
            .'Habilidades-Aptitudes-específicas'.DIRECTORY_SEPARATOR.'test'.DIRECTORY_SEPARATOR.'6';
        $candidatos = [
            $base.DIRECTORY_SEPARATOR.self::ORIGEN_LAMINA_GEMINI,
            $base.DIRECTORY_SEPARATOR.'mejoradas'.DIRECTORY_SEPARATOR.'1.png',
            $base.DIRECTORY_SEPARATOR.'1.png',
        ];

        $origen = null;
        foreach ($candidatos as $ruta) {
            if (File::exists($ruta)) {
                $origen = $ruta;

                break;
            }
        }

        if ($origen === null) {
            $this->command?->warn('No se encontró la lámina de herramientas en test/6.');

            return;
        }

        $extension = strtolower(pathinfo($origen, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
        $this->claveLaminaPublica = self::CARPETA_PUBLICA.'/lamina_herramientas.'.$extension;

        $destinoDir = public_path(self::CARPETA_PUBLICA);
        File::ensureDirectoryExists($destinoDir);
        File::copy($origen, public_path($this->claveLaminaPublica));

        foreach (['png', 'jpg'] as $otra) {
            if ($otra === $extension) {
                continue;
            }
            $obsoleta = $destinoDir.DIRECTORY_SEPARATOR.'lamina_herramientas.'.$otra;
            if (File::exists($obsoleta)) {
                File::delete($obsoleta);
            }
        }
    }

    private function registrarArchivo(): ?int
    {
        if ($this->claveLaminaPublica === null) {
            $this->command?->warn('Falta la lámina en public; las preguntas quedarán sin imagen.');

            return null;
        }

        $ruta = public_path($this->claveLaminaPublica);
        if (! File::exists($ruta)) {
            $this->command?->warn('Falta la lámina en public; las preguntas quedarán sin imagen.');

            return null;
        }

        $mime = str_ends_with($this->claveLaminaPublica, '.png') ? 'image/png' : 'image/jpeg';

        $archivo = Archivo::query()->updateOrCreate(
            ['clave_almacenamiento' => $this->claveLaminaPublica],
            [
                'nombre_original' => basename($this->claveLaminaPublica),
                'mime_type' => $mime,
                'tamano_bytes' => File::size($ruta),
                'hash_sha256' => hash_file('sha256', $ruta),
                'subido_por' => UsuarioSemillaSistema::id(),
            ],
        );

        return (int) $archivo->id;
    }
}
