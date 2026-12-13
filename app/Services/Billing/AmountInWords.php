<?php

namespace App\Services\Billing;

/**
 * Convierte un importe a letras para la leyenda 1000 de SUNAT.
 * Ej: 1180.50 PEN => "MIL CIENTO OCHENTA CON 50/100 SOLES"
 */
class AmountInWords
{
    private const UNITS = [
        '', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ',
        'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE',
        'VEINTIUNO', 'VEINTIDÓS', 'VEINTITRÉS', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISÉIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE',
    ];

    private const TENS = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];

    private const HUNDREDS = [
        '', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS',
        'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS',
    ];

    private const CURRENCIES = [
        'PEN' => 'SOLES',
        'USD' => 'DÓLARES AMERICANOS',
        'EUR' => 'EUROS',
    ];

    public static function convert(float $amount, string $currency = 'PEN'): string
    {
        $amount = round($amount, 2);
        $integer = (int) floor($amount);
        $cents = (int) round(($amount - $integer) * 100);

        if ($cents === 100) {
            $integer++;
            $cents = 0;
        }

        $words = $integer === 0 ? 'CERO' : self::number($integer);
        $currencyName = self::CURRENCIES[$currency] ?? $currency;

        return sprintf('%s CON %02d/100 %s', $words, $cents, $currencyName);
    }

    private static function number(int $n): string
    {
        if ($n >= 1_000_000) {
            $millions = intdiv($n, 1_000_000);
            $rest = $n % 1_000_000;
            $text = $millions === 1 ? 'UN MILLÓN' : self::apocope(self::number($millions)).' MILLONES';

            return trim($text.($rest ? ' '.self::number($rest) : ''));
        }

        if ($n >= 1000) {
            $thousands = intdiv($n, 1000);
            $rest = $n % 1000;
            $text = $thousands === 1 ? 'MIL' : self::apocope(self::hundreds($thousands)).' MIL';

            return trim($text.($rest ? ' '.self::hundreds($rest) : ''));
        }

        return self::hundreds($n);
    }

    private static function hundreds(int $n): string
    {
        if ($n === 100) {
            return 'CIEN';
        }

        $h = intdiv($n, 100);
        $rest = $n % 100;

        $text = self::HUNDREDS[$h];

        if ($rest > 0) {
            $text .= ($text ? ' ' : '').self::tens($rest);
        }

        return $text;
    }

    private static function tens(int $n): string
    {
        if ($n < 30) {
            return self::UNITS[$n];
        }

        $t = intdiv($n, 10);
        $u = $n % 10;

        return self::TENS[$t].($u ? ' Y '.self::UNITS[$u] : '');
    }

    /** "UNO" -> "UN" delante de MIL / MILLONES ("VEINTIÚN MIL", "TREINTA Y UN MIL"). */
    private static function apocope(string $text): string
    {
        if (str_ends_with($text, 'VEINTIUNO')) {
            return substr($text, 0, -strlen('VEINTIUNO')).'VEINTIÚN';
        }
        if (str_ends_with($text, 'UNO')) {
            return substr($text, 0, -3).'UN';
        }

        return $text;
    }
}
