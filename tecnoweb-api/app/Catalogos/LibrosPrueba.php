<?php

namespace App\Catalogos;

use App\Models\Facultad;

use Illuminate\Database\Eloquent\Builder;

/**
 * Libros del banco psicotécnico: 4 familias, sin recorte de ítems.
 */
final class LibrosPrueba
{
    /**
     * Libros fuera del banco del panel (ítems migrados a otro test).
     *
     * @return list<string>
     */
    public static function codigosRetiradosDelBanco(): array
    {
        return ['TEST_INTELIGENCIA_EMOCIONAL'];
    }

    /**
     * @param  Builder<Prueba>  $consulta
     * @return Builder<Prueba>
     */
    public static function aplicarFiltroBancoVisible($consulta)
    {
        return $consulta
            ->where('activa', true)
            ->whereNotIn('codigo', self::codigosRetiradosDelBanco());
    }

    /**
     * @return list<array{codigo: string, nombre: string, familia: string, tiempo_limite_seg: int, descripcion: string}>
     */
    public static function definiciones(): array
    {
        return [
            self::libro('16PF_FORMA_A', '16PF Forma A', 'PERSONALIDAD', 3000, 'Cuestionario de 16 factores, forma A. Se rinden las 187 preguntas.'),
            self::libro('16PF_FORMA_B', '16PF Forma B', 'PERSONALIDAD', 3000, 'Forma paralela. Las 187 preguntas apuntan a los mismos factores A–Q4.'),
            self::libro('ES_USTED_MUY_HABIL', '¿Es usted muy hábil?', 'INTELIGENCIA', 1200, 'Matrices de figuras. Se rinden las 15 preguntas.'),
            self::libro('DOMINOS_D48', 'Dominós D48', 'INTELIGENCIA', 1500, 'Series de fichas. Se rinden las 48 preguntas.'),
            self::libro('RAVEN', 'Matrices progresivas', 'INTELIGENCIA', 2400, 'Raven escala estándar: 5 series (A–E), 60 láminas con opciones en imagen.'),
            self::libro('TMMS_24', 'TMMS-24', 'HABILIDAD_BLANDA', 1200, 'Cuestionario oficial TMMS-24 (Salovey y Mayer): atención, claridad y reparación emocional. 24 afirmaciones.'),
            self::libro('TEST_HABILIDADES_BLANDAS', 'Competencias socioemocionales (forma B)', 'HABILIDAD_BLANDA', 1200, 'Forma paralela del inventario emocional: mismas competencias, orden de ítems distinto. 24 afirmaciones Likert.'),
            self::libro('TEST_LECTURA_COMPRENSIVA_1', 'Test 1: Lectura comprensiva', 'HABILIDAD_ESPECIFICA', 1500, 'Análisis de textos técnicos. Test 1 (20 preguntas).'),
            self::libro('TEST_LECTURA_COMPRENSIVA', 'Test 2: Lectura comprensiva', 'HABILIDAD_ESPECIFICA', 1500, 'Análisis de textos técnicos. Test 2 (20 preguntas).'),
            self::libro('TEST_PURDUE_NO_VERBAL', 'Purdue no verbal Forma A', 'INTELIGENCIA', 1500, 'Test no verbal Forma A. Razonamiento abstracto. 48 series.'),
            self::libro('TEST_PURDUE_NO_VERBAL_FORMA_B', 'Purdue no verbal Forma B', 'INTELIGENCIA', 1500, 'Forma paralela B. Razonamiento abstracto. 48 series.'),
            self::libro('TEST_APTITUD_MECANICA', 'Reconocimiento de herramientas I', 'HABILIDAD_ESPECIFICA', 660, 'Test I: 11 tareas. Lámina de herramientas A–I.'),
            self::libro('TEST_RECONOCIMIENTO_HERRAMIENTAS_2', 'Reconocimiento de herramientas II', 'HABILIDAD_ESPECIFICA', 1860, 'Test II: 31 tareas. Una sola lámina con herramientas A–Z (sin I).'),
            self::libro('TEST_ANALOGIAS_HERRAMIENTAS', 'Analogías de herramientas I', 'HABILIDAD_ESPECIFICA', 480, 'Test I: 8 analogías. Cada ítem lleva su lámina (dibujo numerado y opciones A–D).'),
            self::libro('TEST_ANALOGIAS_HERRAMIENTAS_2', 'Analogías de herramientas II', 'HABILIDAD_ESPECIFICA', 480, 'Test II: 8 analogías. Lámina por ítem (A–D). Libro distinto al Test I.'),
            self::libro('TEST_CODIFICACION', 'Codificación letras-símbolos', 'HABILIDAD_ESPECIFICA', 300, 'Test I: 100 elementos con clave A–J en la lámina.'),
            self::libro('TEST_CONTAR_CRUCES_CEROS', 'Contar cruces y ceros', 'HABILIDAD_ESPECIFICA', 600, 'Test II: 24 preguntas de atención visual sobre una grilla de X y O. Tiempo: 10 minutos.'),
            self::libro('TEST_LABERINTOS_VISOESPACIAL', 'Seguimientos y laberintos', 'HABILIDAD_ESPECIFICA', 1500, 'Test III: 48 seguimientos (1–48) y 2 laberintos (49–50).'),
        ];
    }

    /**
     * Libros por defecto de la facultad. Se rinde uno, rotando dentro de este grupo.
     *
     * @return list<string>
     */
    public static function trioPorFacultad(Facultad $facultad): array
    {
        $texto = mb_strtolower(trim(($facultad->sigla ?? '').' '.$facultad->nombre));

        if (self::contiene($texto, ['ficct', 'computación', 'computacion', 'informática', 'informatica', 'sistemas', 'redes', 'telecom', 'software'])) {
            return ['TEST_LABERINTOS_VISOESPACIAL', 'TEST_LECTURA_COMPRENSIVA', 'TEST_CODIFICACION'];
        }

        if (self::contiene($texto, ['fcet', 'exactas', 'tecnología', 'tecnologia', 'mecánica', 'mecanica', 'civil', 'industrial', 'eléctrica', 'electrica'])) {
            return ['TEST_APTITUD_MECANICA', 'TEST_CODIFICACION', 'TEST_LABERINTOS_VISOESPACIAL'];
        }

        return ['TEST_LECTURA_COMPRENSIVA', 'TEST_CODIFICACION', 'TEST_LABERINTOS_VISOESPACIAL'];
    }

    /**
     * @return list<array{codigo: string, peso: float, modo: string}>
     */
    public static function cuposRotativos(): array
    {
        return [
            ['codigo' => '16PF_FORMA_A', 'peso' => 10.0, 'modo' => 'ALTERNA'],
            ['codigo' => 'ES_USTED_MUY_HABIL', 'peso' => 8.0, 'modo' => 'ALTERNA'],
            ['codigo' => 'TMMS_24', 'peso' => 12.0, 'modo' => 'ALTERNA'],
        ];
    }

    /**
     * @param  list<string>  $frases
     */
    private static function contiene(string $texto, array $frases): bool
    {
        foreach ($frases as $frase) {
            if (str_contains($texto, $frase)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{codigo: string, nombre: string, familia: string, tiempo_limite_seg: int, descripcion: string}|null
     */
    public static function definicionPorCodigo(string $codigo): ?array
    {
        foreach (self::definiciones() as $libro) {
            if ($libro['codigo'] === $codigo) {
                return $libro;
            }
        }

        return null;
    }

    private static function libro(string $codigo, string $nombre, string $familia, int $tiempo, string $descripcion): array
    {
        return [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'familia' => $familia,
            'tiempo_limite_seg' => $tiempo,
            'descripcion' => $descripcion,
        ];
    }
}
