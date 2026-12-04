<?php

namespace Tests\Unit;

use App\Catalogos\Normas16PfChileFormaA;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Normas16PfChileFormaATest extends TestCase
{
    #[DataProvider('casosFactorA')]
    public function test_esten_desde_bruto_factor_a(int $bruto, float $esperado): void
    {
        $this->assertSame($esperado, Normas16PfChileFormaA::estenDesdeBruto('A', $bruto));
    }

  /** @return array<string, array{0: int, 1: float}> */
    public static function casosFactorA(): array
    {
        return [
            'minimo' => [0, 1.0],
            'sten_5' => [9, 5.0],
            'sten_10' => [20, 10.0],
        ];
    }

    public function test_factor_b_salta_esten_cuatro_en_siete(): void
    {
        $this->assertSame(3.0, Normas16PfChileFormaA::estenDesdeBruto('B', 6));
        $this->assertSame(5.0, Normas16PfChileFormaA::estenDesdeBruto('B', 7));
    }
}