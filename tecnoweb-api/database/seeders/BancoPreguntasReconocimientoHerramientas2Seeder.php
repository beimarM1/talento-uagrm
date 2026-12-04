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
 * TEST II — Reconocimiento de herramientas (31 tareas, lámina única A–Z).
 */
class BancoPreguntasReconocimientoHerramientas2Seeder extends Seeder
{
    private const CODIGO_PRUEBA = 'TEST_RECONOCIMIENTO_HERRAMIENTAS_2';

    private const CARPETA_PUBLICA = 'pruebas/reconocimiento-herramientas-2';

    private const ORIGEN_LAMINA_GEMINI = 'Gemini_Generated_Image_6iuspn6iuspn6ius.jpg';

    private ?string $claveLaminaPublica = null;

    private const INDICACIONES = 'Los elementos de la lista son tareas; cada una requiere normalmente una de las '
        .'herramientas o piezas de la lámina (letras A–Z, sin I). Lea cada tarea y seleccione la herramienta necesaria.';

    /** @var list<string> Letras presentes en la lámina (el libro omite la I). */
    private const LETRAS = [
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q',
        'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z',
    ];

    /** @var array<int, string> */
    private const CLAVES = [
        1 => 'A', 2 => 'H', 3 => 'L', 4 => 'F', 5 => 'Q', 6 => 'X', 7 => 'V', 8 => 'R', 9 => 'E', 10 => 'E',
        11 => 'S', 12 => 'K', 13 => 'N', 14 => 'J', 15 => 'U', 16 => 'B', 17 => 'Y', 18 => 'P', 19 => 'D', 20 => 'G',
        21 => 'R', 22 => 'X', 23 => 'T', 24 => 'U', 25 => 'Z', 26 => 'Z', 27 => 'D', 28 => 'T',
        29 => 'M', 30 => 'R', 31 => 'U',
    ];

    /**
     * @return list<string>
     */
    private static function tareas(): array
    {
        return [
            'Trazar el ángulo de corte en los apoyos laterales de roscas de escaleras.',
            'Cortar un ladrillo con precisión.',
            'Marcar líneas paralelas al borde de una tabla.',
            'Unir tubos plaqueados de níquel.',
            'Terminar la superficie plana de un suelo de cemento.',
            'Comprobar que el lado de una forma de hormigón es vertical.',
            'Taladrar un agujero de 1,89 cm. en un canal de hierro de 15,24 cm.',
            'Localizar el centro de una placa circular que tiene un diámetro de 30,48 cm.',
            'Forjar un aro de hierro.',
            'Doblar una varilla de 1,27 cm. para un soporte en U para un tubo de 12,54 centímetros.',
            'Unir un tubo de hierro a un pasamanos.',
            'Biselar un borde curvo de cemento.',
            'Rellenar las junturas de una mampostería vieja.',
            'Poner un ladrillo vidriado en una pared.',
            'Taladrar un agujero en hormigón para un tubo de 2,54 cm.',
            'Acanalar un suelo de cemento para formar bloques.',
            'Trazar una línea precisa para cortar con una sierra a 90° con respecto al borde de una tabla.',
            'Sujetar chapa metálica para soldar.',
            'Localizar un punto para un agujero en el suelo directamente debajo de un punto del techo.',
            'Cortar un canal en hormigón para un tubo con ayuda de la herramienta U.',
            'Marcar una serie de pequeñas distancias iguales.',
            'Trazar una línea horizontal en el centro de una pared.',
            'Manejar una gubia de carpintero.',
            'Manejar un taladro para hacer un agujero de 0,63 cm. en una columna.',
            'Hacer agujeros en madera con gusanillo de rosca.',
            'Manejar un destornillador de berbiquí.',
            'Trazar una línea de tiza.',
            'Unir una juntura con cola de milano.',
            'Doblar una chapa de cobre delgada en forma de cilindro.',
            'Marcar una esquina de tabla para redondearla.',
            'Aplanar el extremo de un tubo de hierro de 2,54 cm. sobre una placa de acero.',
        ];
    }

    public function run(): void
    {
        $prueba = Prueba::query()->where('codigo', self::CODIGO_PRUEBA)->firstOrFail();

        $this->command?->info("Poblando reconocimiento de herramientas II [{$prueba->codigo}] (ID: {$prueba->id})...");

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

                $pregunta = Pregunta::query()->create([
                    'prueba_id' => $prueba->id,
                    'tipo_prueba' => 'TEST',
                    'orden' => $numero,
                    'enunciado' => $this->enunciado($numero, $tarea),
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
        $this->command?->info("Reconocimiento de herramientas II: {$total} ítems (lámina única).");
    }

    private function enunciado(int $numero, string $tarea): string
    {
        if ($numero === 1) {
            return self::INDICACIONES."\n\nÍtem {$numero}. {$tarea} "
                .'Seleccione la letra de la herramienta en la lámina.';
        }

        return "Ítem {$numero}. {$tarea} Seleccione la letra de la herramienta en la lámina (A–Z, sin I).";
    }

    private function sincronizarLamina(): void
    {
        $base = dirname(base_path()).DIRECTORY_SEPARATOR.'TIPOS-DE-TEST'.DIRECTORY_SEPARATOR
            .'Habilidades-Aptitudes-específicas'.DIRECTORY_SEPARATOR.'test'.DIRECTORY_SEPARATOR.'7';
        $mejoradas = $base.DIRECTORY_SEPARATOR.'mejoradas';

        $candidatos = [
            $mejoradas.DIRECTORY_SEPARATOR.self::ORIGEN_LAMINA_GEMINI,
            $mejoradas.DIRECTORY_SEPARATOR.'lamina_herramientas_a_z.png',
            $base.DIRECTORY_SEPARATOR.'lamina_herramientas_a_z.png',
        ];

        $origen = null;
        foreach ($candidatos as $ruta) {
            if (File::exists($ruta)) {
                $origen = $ruta;

                break;
            }
        }

        if ($origen === null) {
            $this->generarLaminaDesdeEscaneos($base);
            foreach (array_slice($candidatos, 1) as $ruta) {
                if (File::exists($ruta)) {
                    $origen = $ruta;

                    break;
                }
            }
        }

        if ($origen === null) {
            $this->command?->warn('No se encontró la lámina A–Z para el test II.');

            return;
        }

        $extension = strtolower(pathinfo($origen, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
        $this->claveLaminaPublica = self::CARPETA_PUBLICA.'/lamina_herramientas_a_z.'.$extension;

        $destinoDir = public_path(self::CARPETA_PUBLICA);
        File::ensureDirectoryExists($destinoDir);
        File::copy($origen, public_path($this->claveLaminaPublica));

        foreach (['png', 'jpg'] as $otra) {
            if ($otra === $extension) {
                continue;
            }
            $obsoleta = $destinoDir.DIRECTORY_SEPARATOR.'lamina_herramientas_a_z.'.$otra;
            if (File::exists($obsoleta)) {
                File::delete($obsoleta);
            }
        }
    }

    private function generarLaminaDesdeEscaneos(string $base): void
    {
        $partes = [
            $base.DIRECTORY_SEPARATOR.'Escáner_20261111 (12)1.png',
            $base.DIRECTORY_SEPARATOR.'Escáner_20261111 (13)111.png',
            $base.DIRECTORY_SEPARATOR.'Escáner_20261111 (14)1232.png',
        ];
        $script = $base.DIRECTORY_SEPARATOR.'ensamblar_lamina_bn.py';

        if (File::exists($script) && collect($partes)->every(fn (string $ruta): bool => File::exists($ruta))) {
            shell_exec('python '.escapeshellarg($script).' 2>&1');
        }
    }

    private function registrarArchivo(): ?int
    {
        if ($this->claveLaminaPublica === null) {
            $this->command?->warn('No hay lámina en public; las preguntas quedan sin imagen.');

            return null;
        }

        $ruta = public_path($this->claveLaminaPublica);
        if (! File::exists($ruta)) {
            $this->command?->warn('No hay lámina en public; las preguntas quedan sin imagen.');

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
