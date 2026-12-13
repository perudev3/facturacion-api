<?php

namespace Tests\Unit;

use App\Services\Billing\AmountInWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_converts(float $amount, string $currency, string $expected): void
    {
        $this->assertSame($expected, AmountInWords::convert($amount, $currency));
    }

    public static function amounts(): array
    {
        return [
            [118, 'PEN', 'CIENTO DIECIOCHO CON 00/100 SOLES'],
            [100, 'PEN', 'CIEN CON 00/100 SOLES'],
            [1180.50, 'PEN', 'MIL CIENTO OCHENTA CON 50/100 SOLES'],
            [21000, 'USD', 'VEINTIÚN MIL CON 00/100 DÓLARES AMERICANOS'],
            [1000000, 'PEN', 'UN MILLÓN CON 00/100 SOLES'],
            [0.5, 'PEN', 'CERO CON 50/100 SOLES'],
        ];
    }
}
