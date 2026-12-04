<?php

namespace App\Catalogos;

/**
 * Cuadro 7.c — normas chilenas adultos (Forma A), N=291.
 * Convierte puntuación bruta por factor a esten (1–10).
 */
final class Normas16PfChileFormaA
{
    /**
     * @var array<string, list<array{min: int, max: int, sten: int}>>
     */
    private const TABLA = [
        'A' => [
            ['min' => 0, 'max' => 3, 'sten' => 1],
            ['min' => 4, 'max' => 5, 'sten' => 2],
            ['min' => 6, 'max' => 6, 'sten' => 3],
            ['min' => 7, 'max' => 8, 'sten' => 4],
            ['min' => 9, 'max' => 9, 'sten' => 5],
            ['min' => 10, 'max' => 11, 'sten' => 6],
            ['min' => 12, 'max' => 12, 'sten' => 7],
            ['min' => 13, 'max' => 14, 'sten' => 8],
            ['min' => 15, 'max' => 15, 'sten' => 9],
            ['min' => 16, 'max' => 20, 'sten' => 10],
        ],
        'B' => [
            ['min' => 0, 'max' => 4, 'sten' => 1],
            ['min' => 5, 'max' => 5, 'sten' => 2],
            ['min' => 6, 'max' => 6, 'sten' => 3],
            ['min' => 7, 'max' => 7, 'sten' => 5],
            ['min' => 8, 'max' => 8, 'sten' => 6],
            ['min' => 9, 'max' => 9, 'sten' => 7],
            ['min' => 10, 'max' => 10, 'sten' => 8],
            ['min' => 11, 'max' => 11, 'sten' => 9],
            ['min' => 12, 'max' => 13, 'sten' => 10],
        ],
        'C' => [
            ['min' => 0, 'max' => 8, 'sten' => 1],
            ['min' => 9, 'max' => 10, 'sten' => 2],
            ['min' => 11, 'max' => 12, 'sten' => 3],
            ['min' => 13, 'max' => 14, 'sten' => 4],
            ['min' => 15, 'max' => 16, 'sten' => 5],
            ['min' => 17, 'max' => 18, 'sten' => 6],
            ['min' => 19, 'max' => 20, 'sten' => 7],
            ['min' => 21, 'max' => 22, 'sten' => 8],
            ['min' => 23, 'max' => 24, 'sten' => 9],
            ['min' => 25, 'max' => 26, 'sten' => 10],
        ],
        'E' => [
            ['min' => 0, 'max' => 3, 'sten' => 1],
            ['min' => 4, 'max' => 6, 'sten' => 2],
            ['min' => 7, 'max' => 8, 'sten' => 3],
            ['min' => 9, 'max' => 10, 'sten' => 4],
            ['min' => 11, 'max' => 13, 'sten' => 5],
            ['min' => 14, 'max' => 15, 'sten' => 6],
            ['min' => 16, 'max' => 17, 'sten' => 7],
            ['min' => 18, 'max' => 20, 'sten' => 8],
            ['min' => 21, 'max' => 22, 'sten' => 9],
            ['min' => 23, 'max' => 26, 'sten' => 10],
        ],
        'F' => [
            ['min' => 0, 'max' => 3, 'sten' => 1],
            ['min' => 4, 'max' => 5, 'sten' => 2],
            ['min' => 6, 'max' => 7, 'sten' => 3],
            ['min' => 8, 'max' => 9, 'sten' => 4],
            ['min' => 10, 'max' => 12, 'sten' => 5],
            ['min' => 13, 'max' => 14, 'sten' => 6],
            ['min' => 15, 'max' => 16, 'sten' => 7],
            ['min' => 17, 'max' => 18, 'sten' => 8],
            ['min' => 19, 'max' => 21, 'sten' => 9],
            ['min' => 22, 'max' => 26, 'sten' => 10],
        ],
        'G' => [
            ['min' => 0, 'max' => 5, 'sten' => 1],
            ['min' => 6, 'max' => 6, 'sten' => 2],
            ['min' => 7, 'max' => 8, 'sten' => 3],
            ['min' => 9, 'max' => 10, 'sten' => 4],
            ['min' => 11, 'max' => 12, 'sten' => 5],
            ['min' => 13, 'max' => 13, 'sten' => 6],
            ['min' => 14, 'max' => 15, 'sten' => 7],
            ['min' => 16, 'max' => 17, 'sten' => 8],
            ['min' => 18, 'max' => 19, 'sten' => 9],
            ['min' => 20, 'max' => 20, 'sten' => 10],
        ],
        'H' => [
            ['min' => 0, 'max' => 1, 'sten' => 1],
            ['min' => 2, 'max' => 4, 'sten' => 2],
            ['min' => 5, 'max' => 7, 'sten' => 3],
            ['min' => 8, 'max' => 9, 'sten' => 4],
            ['min' => 10, 'max' => 12, 'sten' => 5],
            ['min' => 13, 'max' => 15, 'sten' => 6],
            ['min' => 16, 'max' => 17, 'sten' => 7],
            ['min' => 18, 'max' => 20, 'sten' => 8],
            ['min' => 21, 'max' => 22, 'sten' => 9],
            ['min' => 23, 'max' => 26, 'sten' => 10],
        ],
        'I' => [
            ['min' => 0, 'max' => 2, 'sten' => 1],
            ['min' => 3, 'max' => 4, 'sten' => 2],
            ['min' => 5, 'max' => 6, 'sten' => 3],
            ['min' => 7, 'max' => 8, 'sten' => 4],
            ['min' => 9, 'max' => 10, 'sten' => 5],
            ['min' => 11, 'max' => 12, 'sten' => 6],
            ['min' => 13, 'max' => 14, 'sten' => 7],
            ['min' => 15, 'max' => 15, 'sten' => 8],
            ['min' => 16, 'max' => 17, 'sten' => 9],
            ['min' => 18, 'max' => 20, 'sten' => 10],
        ],
        'L' => [
            ['min' => 0, 'max' => 5, 'sten' => 1],
            ['min' => 6, 'max' => 7, 'sten' => 2],
            ['min' => 8, 'max' => 8, 'sten' => 3],
            ['min' => 9, 'max' => 10, 'sten' => 4],
            ['min' => 11, 'max' => 11, 'sten' => 5],
            ['min' => 12, 'max' => 13, 'sten' => 6],
            ['min' => 14, 'max' => 14, 'sten' => 7],
            ['min' => 15, 'max' => 16, 'sten' => 8],
            ['min' => 17, 'max' => 17, 'sten' => 9],
            ['min' => 18, 'max' => 20, 'sten' => 10],
        ],
        'M' => [
            ['min' => 0, 'max' => 6, 'sten' => 1],
            ['min' => 7, 'max' => 8, 'sten' => 2],
            ['min' => 9, 'max' => 9, 'sten' => 3],
            ['min' => 10, 'max' => 11, 'sten' => 4],
            ['min' => 12, 'max' => 13, 'sten' => 5],
            ['min' => 14, 'max' => 15, 'sten' => 6],
            ['min' => 16, 'max' => 17, 'sten' => 7],
            ['min' => 18, 'max' => 18, 'sten' => 8],
            ['min' => 19, 'max' => 20, 'sten' => 9],
            ['min' => 21, 'max' => 26, 'sten' => 10],
        ],
        'N' => [
            ['min' => 0, 'max' => 5, 'sten' => 1],
            ['min' => 6, 'max' => 7, 'sten' => 2],
            ['min' => 8, 'max' => 8, 'sten' => 3],
            ['min' => 9, 'max' => 9, 'sten' => 4],
            ['min' => 10, 'max' => 11, 'sten' => 5],
            ['min' => 12, 'max' => 12, 'sten' => 6],
            ['min' => 13, 'max' => 14, 'sten' => 7],
            ['min' => 15, 'max' => 15, 'sten' => 8],
            ['min' => 16, 'max' => 16, 'sten' => 9],
            ['min' => 17, 'max' => 20, 'sten' => 10],
        ],
        'O' => [
            ['min' => 0, 'max' => 3, 'sten' => 1],
            ['min' => 4, 'max' => 5, 'sten' => 2],
            ['min' => 6, 'max' => 7, 'sten' => 3],
            ['min' => 8, 'max' => 9, 'sten' => 4],
            ['min' => 10, 'max' => 11, 'sten' => 5],
            ['min' => 12, 'max' => 13, 'sten' => 6],
            ['min' => 14, 'max' => 15, 'sten' => 7],
            ['min' => 16, 'max' => 17, 'sten' => 8],
            ['min' => 18, 'max' => 18, 'sten' => 9],
            ['min' => 19, 'max' => 26, 'sten' => 10],
        ],
        'Q1' => [
            ['min' => 0, 'max' => 5, 'sten' => 1],
            ['min' => 6, 'max' => 6, 'sten' => 2],
            ['min' => 7, 'max' => 8, 'sten' => 3],
            ['min' => 9, 'max' => 9, 'sten' => 4],
            ['min' => 10, 'max' => 10, 'sten' => 5],
            ['min' => 11, 'max' => 12, 'sten' => 6],
            ['min' => 13, 'max' => 13, 'sten' => 7],
            ['min' => 14, 'max' => 14, 'sten' => 8],
            ['min' => 15, 'max' => 16, 'sten' => 9],
            ['min' => 17, 'max' => 20, 'sten' => 10],
        ],
        'Q2' => [
            ['min' => 0, 'max' => 5, 'sten' => 1],
            ['min' => 6, 'max' => 7, 'sten' => 2],
            ['min' => 8, 'max' => 9, 'sten' => 3],
            ['min' => 10, 'max' => 10, 'sten' => 4],
            ['min' => 11, 'max' => 12, 'sten' => 5],
            ['min' => 13, 'max' => 13, 'sten' => 6],
            ['min' => 14, 'max' => 15, 'sten' => 7],
            ['min' => 16, 'max' => 16, 'sten' => 8],
            ['min' => 17, 'max' => 18, 'sten' => 9],
            ['min' => 19, 'max' => 20, 'sten' => 10],
        ],
        'Q3' => [
            ['min' => 0, 'max' => 3, 'sten' => 1],
            ['min' => 4, 'max' => 5, 'sten' => 2],
            ['min' => 6, 'max' => 7, 'sten' => 3],
            ['min' => 8, 'max' => 8, 'sten' => 4],
            ['min' => 9, 'max' => 10, 'sten' => 5],
            ['min' => 11, 'max' => 12, 'sten' => 6],
            ['min' => 13, 'max' => 13, 'sten' => 7],
            ['min' => 14, 'max' => 15, 'sten' => 8],
            ['min' => 16, 'max' => 17, 'sten' => 9],
            ['min' => 18, 'max' => 20, 'sten' => 10],
        ],
        'Q4' => [
            ['min' => 0, 'max' => 1, 'sten' => 1],
            ['min' => 2, 'max' => 4, 'sten' => 2],
            ['min' => 5, 'max' => 6, 'sten' => 3],
            ['min' => 7, 'max' => 9, 'sten' => 4],
            ['min' => 10, 'max' => 11, 'sten' => 5],
            ['min' => 12, 'max' => 14, 'sten' => 6],
            ['min' => 15, 'max' => 16, 'sten' => 7],
            ['min' => 17, 'max' => 19, 'sten' => 8],
            ['min' => 20, 'max' => 21, 'sten' => 9],
            ['min' => 22, 'max' => 26, 'sten' => 10],
        ],
    ];

    public static function estenDesdeBruto(string $factor, float $bruto): ?float
    {
        $factor = strtoupper(trim($factor));
        $rangos = self::TABLA[$factor] ?? null;
        if ($rangos === null) {
            return null;
        }

        $entero = (int) round($bruto);
        foreach ($rangos as $rango) {
            if ($entero >= $rango['min'] && $entero <= $rango['max']) {
                return (float) $rango['sten'];
            }
        }

        if ($entero < $rangos[0]['min']) {
            return (float) $rangos[0]['sten'];
        }

        $ultimo = $rangos[array_key_last($rangos)];

        return (float) $ultimo['sten'];
    }
}