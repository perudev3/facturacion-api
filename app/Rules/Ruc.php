<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida RUC peruano: 11 dígitos, prefijo válido y dígito verificador (módulo 11). */
class Ruc implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid((string) $value)) {
            $fail('El :attribute no es un RUC válido.');
        }
    }

    public static function isValid(string $ruc): bool
    {
        if (! preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc)) {
            return false;
        }

        // RUC de pruebas usado en el entorno beta de SUNAT
        if ($ruc === '20000000001') {
            return true;
        }

        $factors = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (int) $ruc[$i] * $factors[$i];
        }

        $check = 11 - ($sum % 11);
        $check = match ($check) {
            10 => 0,
            11 => 1,
            default => $check,
        };

        return $check === (int) $ruc[10];
    }
}
