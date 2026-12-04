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
 * TEST II — Contar cruces y ceros (24 ítems, 10 minutos).
 * La lámina es la grilla limpia de TIPOS-DE-TEST/.../test/2.
 * La clave se contó sobre esa grilla. La hoja azul del mismo folder es una
 * respuesta marcada, no la clave del libro.
 */
class BancoPreguntasContarCrucesCerosSeeder extends Seeder
{
    private const CLAVE = 'pruebas/contar-cruces-ceros/diagrama.jpg';

    public function run(): void
    {
        $prueba = Prueba::query()->where('codigo', 'TEST_CONTAR_CRUCES_CEROS')->firstOrFail();

        $this->command?->info("Poblando contar cruces y ceros [{$prueba->codigo}] (ID: {$prueba->id})...");

        $this->sincronizarDiagrama();

        DB::transaction(function () use ($prueba): void {
            $preguntasIds = Pregunta::query()->where('prueba_id', $prueba->id)->pluck('id');
            if ($preguntasIds->isNotEmpty()) {
                DB::table('talento.respuesta_intento')->whereIn('pregunta_id', $preguntasIds)->delete();
                Pregunta::query()->where('prueba_id', $prueba->id)->delete();
            }

            $archivoId = $this->archivoDiagrama();

            foreach (self::items() as $orden => $item) {
                $pregunta = Pregunta::query()->create([
                    'prueba_id' => $prueba->id,
                    'tipo_prueba' => 'TEST',
                    'orden' => $orden + 1,
                    'enunciado' => $item['enunciado'],
                    'imagen_archivo_id' => $archivoId,
                ]);

                $opciones = [];
                foreach ($item['opciones'] as $indice => $texto) {
                    $etiqueta = chr(65 + $indice);
                    $opciones[] = [
                        'pregunta_id' => $pregunta->id,
                        'etiqueta' => $etiqueta,
                        'texto' => $texto,
                        'puntaje' => $etiqueta === $item['correcta'] ? '1.00' : '0.00',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                OpcionPregunta::query()->insert($opciones);
            }
        });

        $total = Pregunta::query()->where('prueba_id', $prueba->id)->count();
        $this->command?->info("Contar cruces y ceros: {$total} ítems cargados.");
    }

    private function sincronizarDiagrama(): void
    {
        $destino = public_path('pruebas/contar-cruces-ceros');
        File::ensureDirectoryExists($destino);

        $origen = dirname(base_path()).DIRECTORY_SEPARATOR.'TIPOS-DE-TEST'.DIRECTORY_SEPARATOR
            .'Habilidades-Aptitudes-específicas'.DIRECTORY_SEPARATOR.'test'.DIRECTORY_SEPARATOR.'2'
            .DIRECTORY_SEPARATOR.'WhatsApp Image 2026-12-03 at 18.21.37.jpeg';

        if (! File::exists($origen)) {
            $this->command?->warn("No se encontró la grilla en {$origen}.");

            return;
        }

        File::copy($origen, $destino.DIRECTORY_SEPARATOR.'diagrama.jpg');
    }

    private function archivoDiagrama(): ?int
    {
        $ruta = public_path(self::CLAVE);
        if (! File::exists($ruta)) {
            $this->command?->warn('La grilla no está en public; las preguntas quedan sin imagen.');

            return null;
        }

        $archivo = Archivo::query()->updateOrCreate(
            ['clave_almacenamiento' => self::CLAVE],
            [
                'nombre_original' => 'diagrama.jpg',
                'mime_type' => 'image/jpeg',
                'tamano_bytes' => File::size($ruta),
                'hash_sha256' => hash_file('sha256', $ruta),
                'subido_por' => UsuarioSemillaSistema::id(),
            ],
        );

        return $archivo->id;
    }

    /**
     * @return list<array{enunciado: string, opciones: list<string>, correcta: string}>
     */
    private static function items(): array
    {
        return [
            self::item('¿Cuántas X hay en la Hilera 1, Columna B?', ['14', '16', '17', '18'], 'ninguna', 'B'),
            self::item('¿Cuántos O hay en la Hilera 1, Columnas A y B?', ['30', '31', '33', '34'], 'ninguno', 'A'),
            self::item('¿Cuántas X hay en la Hilera 2, Columna C?', ['10', '11', '12', '14'], 'ninguna', 'E'),
            self::item('¿Cuántos O hay en la Hilera 3, Columna C?', ['12', '13', '15', '16'], 'ninguno', 'E'),
            self::item('¿Cuántas X y O hay en la Hilera 3, Columna B?', ['25', '26', '27', '29'], 'ninguno', 'B'),
            self::item('¿Cuántas X hay en la Hilera 4, Columna A?', ['13', '14', '16', '17'], 'ninguna', 'E'),
            self::item('¿Cuántas X hay en la Hilera 2, Columna D?', ['11', '12', '14', '15'], 'ninguna', 'E'),
            self::item('¿Cuántos O hay en la Hilera 2, Columna C?', ['10', '11', '12', '14'], 'ninguno', 'C'),
            self::item('¿Cuántas X y O hay en la Hilera 3, Columna E?', ['24', '25', '26', '22'], 'ninguno', 'C'),
            self::item('¿Cuántos O hay en la Hilera 3, Columna E?', ['10', '11', '12', '13'], 'ninguno', 'E'),
            self::item('¿Cuántas X hay en la Hilera 1, Columna E?', ['16', '17', '19', '20'], 'ninguna', 'B'),
            self::item('¿Cuántos O hay en la Hilera 4, Columna D?', ['11', '12', '14', '15'], 'ninguno', 'E'),
            self::item('¿Cuántos O hay en las Hileras 2 y 3, Columna C?', ['22', '23', '24', '25'], 'ninguno', 'B'),
            self::item('¿Cuántas X hay en la Hilera 4, Columnas D y E?', ['25', '26', '27', '28'], 'ninguna', 'D'),
            self::item('¿Cuántas X y O hay en la Hilera 2, Columna C?', ['25', '26', '27', '28'], 'ninguna', 'A'),
            self::item('¿Cuántos O hay en la Hilera 2, Columna E?', ['13', '14', '15', '16'], 'ninguno', 'B'),
            self::item('¿Cuántos O hay en la Hilera 4, Columna A?', ['17', '18', '20', '21'], 'ninguno', 'A'),
            self::item('¿Cuántas X hay en las Hileras 2 y 3, Columna C?', ['27', '28', '29', '31'], 'ninguna', 'E'),
            self::item('¿Cuántos O hay en la Hilera 4, Columnas B y C?', ['21', '22', '23', '24'], 'ninguno', 'D'),
            self::item('¿Cuántas X y O hay en la Hilera 3, Columnas D y E?', ['49', '50', '51', '52'], 'ninguno', 'C'),
            self::item('¿Cuántos O hay en la Hilera 1, Columna D?', ['13', '14', '15', '16'], 'ninguno', 'E'),
            self::item('¿Cuántas X hay en la Hilera 4, Columna B?', ['15', '16', '18', '19'], 'ninguna', 'A'),
            self::item('¿Cuántos O hay en las Hileras 2, 3 y 4, Columna B?', ['30', '31', '32', '33'], 'ninguno', 'D'),
            self::item('¿Cuántas X hay en la Hilera 3, Columnas C, D y E?', ['39', '40', '42', '43'], 'ninguna', 'C'),
        ];
    }

    /**
     * @param  list<string>  $numeros
     * @return array{enunciado: string, opciones: list<string>, correcta: string}
     */
    private static function item(string $enunciado, array $numeros, string $cierre, string $correcta): array
    {
        $textoCierre = $cierre === 'ninguna' ? 'Ninguna de estas' : 'Ninguno de estos';

        return [
            'enunciado' => $enunciado,
            'opciones' => [...$numeros, $textoCierre],
            'correcta' => $correcta,
        ];
    }
}
